<?php

namespace App\Services;

use App\Exceptions\AttendanceAlreadyMarkedException;
use App\Exceptions\AttendanceNotCorrectableException;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\JustificationAlreadyInCycleException;
use App\Exceptions\JustificationAlreadyPendingException;
use App\Exceptions\JustificationNotPendingException;
use App\Exceptions\JustificationPaymentRequiredException;
use App\Exceptions\JustificationWindowException;
use App\Models\Attendance;
use App\Models\AttendanceType;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso de asistencia: registro de marcas, control del saldo del
 * ticket, reserva de faltas justificadas y su reposición.
 */
class AttendanceService
{
    /** Hora de cierre del plazo de reposición (America/La_Paz). */
    private const DEADLINE_HOUR = 21;

    /** Días calendario de vigencia de una falta justificada. */
    private const MAKEUP_DAYS = 15;

    private const TIMEZONE = 'America/La_Paz';

    /**
     * Tamaño de página del pase de lista.
     */
    public const ROSTER_PER_PAGE = 15;

    /**
     * Consulta operativa del día: alumnos activos con su ticket, saldo,
     * clases disponibles y las marcas registradas en la fecha.
     *
     * @param  array{date?: string|null, search?: string|null, branch_id?: int|string|null, group_id?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function roster(array $filters): LengthAwarePaginator
    {
        $date = $filters['date'] ?? now()->toDateString();

        return Student::query()
            ->active()
            ->whereHas('ticket')
            ->with([
                'registration.group.branch:id,name',
                'registration.group.groupType:id,name',
                'ticket',
                'ticket.attendances' => fn ($query) => $query
                    ->where('date', $date)
                    ->with('attendanceType:code,name')
                    ->orderBy('record_kind'),
            ])
            ->withCount([
                'attendances as pending_justifications_count' => fn (Builder $query) => $query
                    ->where('record_kind', Attendance::RECORD_SESSION)
                    ->where('attendance_type_code', AttendanceType::CODE_JUSTIFIED)
                    ->where('makeup_status', Attendance::MAKEUP_PENDING),
            ])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($filters['branch_id'] ?? null, function (Builder $query, int|string $branchId): void {
                $query->whereHas('registration.group', function (Builder $group) use ($branchId): void {
                    $group->where('branch_id', $branchId);
                });
            })
            ->when($filters['group_id'] ?? null, function (Builder $query, int|string $groupId): void {
                $query->whereHas('registration', function (Builder $registration) use ($groupId): void {
                    $registration->where('group_id', $groupId);
                });
            })
            ->orderBy('name')
            ->paginate(self::ROSTER_PER_PAGE)
            ->withQueryString();
    }

    /**
     * Sedes disponibles para filtrar el pase de lista.
     *
     * @return Collection<int, Branch>
     */
    public function rosterBranches(): Collection
    {
        return Branch::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Grupos activos disponibles para filtrar el pase de lista.
     *
     * @return Collection<int, Group>
     */
    public function rosterGroups(int|string|null $branchId = null): Collection
    {
        return Group::query()
            ->active()
            ->when($branchId, function (Builder $query, int|string $branchId): void {
                $query->where('branch_id', $branchId);
            })
            ->with(['branch:id,name', 'groupType:id,name'])
            ->orderBy('branch_id')
            ->orderBy('hour_start')
            ->get(['id', 'branch_id', 'group_type_id', 'hour_start', 'hour_end']);
    }

    /**
     * Registra una marca de clase y actualiza el ticket en una sola
     * transacción, bloqueando el ticket para evitar carreras.
     *
     * @param  array{ticket_id: int|string, date: string, attendance_type_code: string, makeup_attendance_id?: int|string}  $data
     */
    public function register(array $data): Attendance
    {
        return DB::transaction(function () use ($data): Attendance {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($data['ticket_id']);
            $code = $data['attendance_type_code'];

            if (Attendance::query()->forTicketOnDate($ticket, $data['date'])->exists()) {
                throw AttendanceAlreadyMarkedException::forDate();
            }

            if ($code === AttendanceType::CODE_JUSTIFIED) {
                return $this->registerJustification($ticket, $data['date']);
            }

            if ($code === AttendanceType::CODE_MAKEUP) {
                return $this->registerMakeup($ticket, $data['date'], (int) $data['makeup_attendance_id']);
            }

            // Solo las marcas de clase necesitan el costo del catálogo.
            $type = AttendanceType::query()->findOrFail($code);

            return $this->registerSession($ticket, $data['date'], $type);
        });
    }

    /**
     * Corrige el tipo de una marca de clase y ajusta el saldo por la
     * diferencia de costo, en una sola transacción.
     *
     * @param  array{attendance_type_code: string}  $data
     */
    public function correct(Attendance $attendance, array $data): Attendance
    {
        return DB::transaction(function () use ($attendance, $data): Attendance {
            // Orden de bloqueo: ticket → marca, igual que en `register()`,
            // para evitar interbloqueos entre operaciones concurrentes.
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($attendance->ticket_id);
            $mark = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);

            $this->ensureCorrectable($mark);

            $newType = AttendanceType::query()->findOrFail($data['attendance_type_code']);

            if ($newType->code === $mark->attendance_type_code) {
                throw AttendanceNotCorrectableException::sameType();
            }

            if ($newType->code === AttendanceType::CODE_MAKEUP) {
                throw AttendanceNotCorrectableException::forMakeupTarget();
            }

            $wasPendingJustification = $mark->attendance_type_code === AttendanceType::CODE_JUSTIFIED;
            $becomesJustification = $newType->code === AttendanceType::CODE_JUSTIFIED;

            // Una sola consulta: la usan la validación de `J` y el cálculo
            // de clases libres.
            $pending = Attendance::query()->pendingJustifications($ticket->id)->count();

            if ($becomesJustification) {
                $this->ensureJustificationAllowed($ticket, $mark->date->toDateString(), $pending);
            }

            $oldType = $mark->attendanceType()->firstOrFail();
            $oldCost = $this->creditCost($oldType);
            $newCost = $this->creditCost($newType);

            // La `J` que se cierra deja de contar como reserva antes de
            // calcular las clases libres resultantes.
            $pending -= $wasPendingJustification ? 1 : 0;

            $balanceAfterRefund = $ticket->credits_balance + $oldCost;
            $reserved = $becomesJustification ? 1 : 0;

            if ($balanceAfterRefund - $pending - $newCost < $reserved) {
                throw $becomesJustification
                    ? InsufficientCreditsException::forReservation()
                    : InsufficientCreditsException::forType();
            }

            $mark->update([
                'attendance_type_code' => $newType->code,
                'expired_at' => $becomesJustification
                    ? $this->makeupDeadline($mark->date->toDateString())
                    : null,
                'makeup_status' => $becomesJustification ? Attendance::MAKEUP_PENDING : null,
            ]);

            $ticket->update(['credits_balance' => $balanceAfterRefund - $newCost]);

            return $mark;
        });
    }

    /**
     * Cierre diario de faltas justificadas vencidas: cuando no hubo
     * reposición antes de las 21:00 de `expired_at`, crea la `F` de
     * seguimiento, marca la reserva como expirada y consume la clase.
     *
     * Es idempotente: una `J` ya resuelta o expirada no se vuelve a procesar.
     *
     * @return int Cantidad de justificaciones cerradas.
     */
    public function closeExpiredJustifications(?Carbon $now = null): int
    {
        $now ??= Carbon::now(self::TIMEZONE);
        $today = $now->toDateString();

        $candidates = Attendance::query()
            ->where('record_kind', Attendance::RECORD_SESSION)
            ->where('attendance_type_code', AttendanceType::CODE_JUSTIFIED)
            ->where('makeup_status', Attendance::MAKEUP_PENDING)
            ->whereDate('expired_at', '<=', $today)
            ->whereDoesntHave('makeupResult')
            ->orderBy('expired_at')
            ->orderBy('id')
            ->get();

        $closed = 0;

        foreach ($candidates as $justification) {
            if ($this->expireJustification($justification, $now)) {
                $closed++;
            }
        }

        return $closed;
    }

    /**
     * Marca de clase normal (`P`, `F`, `H`, `S`). Las que consumen exigen
     * una clase libre: el saldo menos las clases reservadas por una `J`.
     */
    private function registerSession(Ticket $ticket, string $date, AttendanceType $type): Attendance
    {
        $cost = $this->creditCost($type);

        if ($cost > 0 && $this->availableCredits($ticket) < $cost) {
            throw InsufficientCreditsException::forType();
        }

        $attendance = $ticket->attendances()->create([
            'date' => $date,
            'record_kind' => Attendance::RECORD_SESSION,
            'attendance_type_code' => $type->code,
        ]);

        if ($cost > 0) {
            $ticket->decrement('credits_balance', $cost);
        }

        return $attendance;
    }

    /**
     * Falta justificada: no descuenta saldo, reserva una clase y vence a
     * los `MAKEUP_DAYS` días calendario. Solo se permite una por pago y
     * una pendiente.
     */
    private function registerJustification(Ticket $ticket, string $date): Attendance
    {
        $pending = Attendance::query()->pendingJustifications($ticket->id)->count();

        $this->ensureJustificationAllowed($ticket, $date, $pending, requiresReservedClass: true);

        return $ticket->attendances()->create([
            'date' => $date,
            'record_kind' => Attendance::RECORD_SESSION,
            'attendance_type_code' => AttendanceType::CODE_JUSTIFIED,
            'expired_at' => $this->makeupDeadline($date),
            'makeup_status' => Attendance::MAKEUP_PENDING,
        ]);
    }

    /**
     * Reposición: resuelve una `J` pendiente, consume la clase reservada
     * y deja la justificación como completada.
     */
    private function registerMakeup(Ticket $ticket, string $date, int $justificationId): Attendance
    {
        $justification = $this->pendingJustification($ticket, $justificationId);

        $this->ensureMakeupWindow($justification, $date);

        if ($ticket->credits_balance < 1) {
            throw InsufficientCreditsException::forType();
        }

        $makeup = $ticket->attendances()->create([
            'date' => $date,
            'record_kind' => Attendance::RECORD_SESSION,
            'attendance_type_code' => AttendanceType::CODE_MAKEUP,
            'makeup_attendance_id' => $justification->id,
        ]);

        $justification->update(['makeup_status' => Attendance::MAKEUP_COMPLETED]);
        $ticket->decrement('credits_balance', 1);

        return $makeup;
    }

    /**
     * Cierra una `J` vencida en una transacción: crea la `F` de
     * seguimiento, deja la reserva expirada y descuenta la clase reservada.
     */
    private function expireJustification(Attendance $justification, Carbon $now): bool
    {
        return DB::transaction(function () use ($justification, $now): bool {
            $locked = Attendance::query()->lockForUpdate()->find($justification->id);

            if ($locked === null || ! $this->isExpired($locked, $now)) {
                return false;
            }

            $ticket = Ticket::query()->lockForUpdate()->find($locked->ticket_id);

            if ($ticket === null) {
                return false;
            }

            $ticket->attendances()->create([
                'date' => $locked->expired_at->toDateString(),
                'record_kind' => Attendance::RECORD_FOLLOWUP,
                'attendance_type_code' => AttendanceType::CODE_ABSENCE,
                'makeup_attendance_id' => $locked->id,
            ]);

            $locked->update(['makeup_status' => Attendance::MAKEUP_EXPIRED]);

            if ($ticket->credits_balance > 0) {
                $ticket->decrement('credits_balance');
            }

            return true;
        });
    }

    /**
     * Indica si la `J` sigue pendiente, sin resultado vinculado y ya pasó
     * el corte de las 21:00 de su vencimiento.
     */
    private function isExpired(Attendance $justification, Carbon $now): bool
    {
        if ($justification->record_kind !== Attendance::RECORD_SESSION
            || $justification->attendance_type_code !== AttendanceType::CODE_JUSTIFIED
            || $justification->makeup_status !== Attendance::MAKEUP_PENDING
            || $justification->expired_at === null
            || $justification->makeupResult()->exists()) {
            return false;
        }

        $deadline = Carbon::parse($justification->expired_at->toDateString(), self::TIMEZONE)
            ->setTime(self::DEADLINE_HOUR, 0);

        return $now->greaterThanOrEqualTo($deadline);
    }

    /**
     * Recupera la `J` pendiente del ticket que se quiere reponer.
     */
    private function pendingJustification(Ticket $ticket, int $id): Attendance
    {
        $justification = Attendance::pendingJustificationsForAttendance($ticket->id, $id);

        if ($justification === null) {
            throw JustificationNotPendingException::forTicket();
        }

        return $justification;
    }

    /**
     * La `R` debe caer hasta `expired_at` y registrarse antes de las 21:00
     * de ese día (America/La_Paz).
     */
    private function ensureMakeupWindow(Attendance $justification, string $date): void
    {
        $expiredAt = $justification->expired_at;

        if ($date > $expiredAt->toDateString()) {
            throw JustificationWindowException::dateAfterExpiration();
        }

        $deadline = $expiredAt->copy()->setTime(self::DEADLINE_HOUR, 0);

        if (Carbon::now(self::TIMEZONE)->greaterThanOrEqualTo($deadline)) {
            throw JustificationWindowException::deadlinePassed();
        }
    }

    /**
     * Valida que la marca sea corregible y que su reserva, si existe,
     * siga abierta.
     */
    private function ensureCorrectable(Attendance $mark): void
    {
        if ($mark->record_kind !== Attendance::RECORD_SESSION) {
            throw AttendanceNotCorrectableException::forRecordKind();
        }

        if ($mark->attendance_type_code === AttendanceType::CODE_MAKEUP) {
            throw AttendanceNotCorrectableException::forMakeup();
        }

        if ($mark->attendance_type_code === AttendanceType::CODE_JUSTIFIED) {
            $resolved = $mark->makeup_status !== Attendance::MAKEUP_PENDING
                || $mark->makeupResult()->exists();

            if ($resolved) {
                throw AttendanceNotCorrectableException::forResolvedJustification();
            }
        }
    }

    /**
     * Reglas comunes de la falta justificada: sin otra `J` pendiente, con un
     * pago vigente y como máximo una por ciclo de pago.
     *
     * @param  int  $pending  Justificaciones pendientes ya consultadas por el llamador.
     * @param  bool  $requiresReservedClass  Exige saldo para reservar la clase. Se usa en el
     *                                       alta directa; en la corrección el saldo se
     *                                       recalcula con la devolución del tipo anterior.
     */
    private function ensureJustificationAllowed(Ticket $ticket, string $date, int $pending, bool $requiresReservedClass = false): void
    {
        if ($pending > 0) {
            throw JustificationAlreadyPendingException::forTicket();
        }

        if ($requiresReservedClass && $ticket->credits_balance < 1) {
            throw InsufficientCreditsException::forReservation();
        }

        $paymentDate = Payment::lastEligiblePaymentDate($ticket->student_id, $date);

        if ($paymentDate === null) {
            throw JustificationPaymentRequiredException::forDate();
        }

        if (Attendance::query()->justificationsSince($ticket->id, $paymentDate, $date)->exists()) {
            throw JustificationAlreadyInCycleException::forPayment();
        }
    }

    /**
     * Clases libres del ticket: saldo menos las clases reservadas por una `J`.
     */
    private function availableCredits(Ticket $ticket): int
    {
        return $ticket->credits_balance - Attendance::query()->pendingJustifications($ticket->id)->count();
    }

    /**
     * Fecha de vencimiento de una falta justificada registrada en `$date`.
     */
    private function makeupDeadline(string $date): string
    {
        return Carbon::parse($date)->addDays(self::MAKEUP_DAYS)->toDateString();
    }

    /**
     * Clases que consume una marca según el catálogo (`credit_delta`).
     */
    private function creditCost(AttendanceType $type): int
    {
        return max(0, -$type->credit_delta);
    }
}
