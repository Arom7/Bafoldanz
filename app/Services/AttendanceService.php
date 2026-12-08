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

    private const TIMEZONE = 'America/La_Paz';

    /**
     * Tamaño de página del pase de lista.
     */
    public const ROSTER_PER_PAGE = 15;

    /**
     * Consulta operativa del día: alumnos activos con su ticket, saldo,
     * clases disponibles y las marcas registradas en la fecha.
     *
     * @param  array{date?: string|null, group_id?: int|string|null}  $filters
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
                    ->whereDate('date', $date)
                    ->with('attendanceType:code,name')
                    ->orderBy('record_kind'),
            ])
            ->withCount([
                'attendances as pending_justifications_count' => fn (Builder $query) => $query
                    ->where('record_kind', 'session')
                    ->where('attendance_type_code', 'J')
                    ->where('makeup_status', 'pending'),
            ])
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
     * Grupos activos disponibles para filtrar el pase de lista.
     *
     * @return Collection<int, Group>
     */
    public function rosterGroups(): Collection
    {
        return Group::query()
            ->active()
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

            $type = AttendanceType::query()->findOrFail($data['attendance_type_code']);

            if (Attendance::query()->alreadyMarked($ticket, $data['date'])) {
                throw AttendanceAlreadyMarkedException::forDate();
            }

            if ($type->code === 'J') {
                return $this->registerJustification($ticket, $data['date']);
            }

            if ($type->code === 'R') {
                return $this->registerMakeup($ticket, $data['date'], (int) $data['makeup_attendance_id']);
            }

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
            $mark = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($mark->ticket_id);

            $this->ensureCorrectable($mark);

            $newType = AttendanceType::query()->findOrFail($data['attendance_type_code']);

            if ($newType->code === $mark->attendance_type_code) {
                throw AttendanceNotCorrectableException::sameType();
            }

            if ($newType->code === 'R') {
                throw AttendanceNotCorrectableException::forMakeupTarget();
            }

            $wasPendingJustification = $mark->attendance_type_code === 'J';
            $becomesJustification = $newType->code === 'J';

            if ($becomesJustification) {
                $this->ensureJustificationCanBeCorrected($ticket, $mark);
            }

            $oldType = AttendanceType::query()->findOrFail($mark->attendance_type_code);
            $oldCost = $this->creditCost($oldType);
            $newCost = $this->creditCost($newType);

            // La `J` que se cierra deja de contar como reserva antes de
            // calcular las clases libres resultantes.
            $pending = Attendance::query()->pendingJustifications($ticket->id)
                - ($wasPendingJustification ? 1 : 0);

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
                    ? Carbon::parse($mark->date->toDateString())->addDays(15)->toDateString()
                    : null,
                'makeup_status' => $becomesJustification ? 'pending' : null,
            ]);

            $ticket->update(['credits_balance' => $balanceAfterRefund - $newCost]);

            return $mark;
        });
    }

    /**
     * Marca de clase normal (`P`, `F`, `H`, `S`). Las que consumen exigen
     * una clase libre: el saldo menos las clases reservadas por una `J`.
     */
    private function registerSession(Ticket $ticket, string $date, AttendanceType $type): Attendance
    {
        $cost = $this->creditCost($type);

        if ($cost > 0) {
            $available = $ticket->credits_balance - Attendance::query()->pendingJustifications($ticket->id);

            if ($available < $cost) {
                throw InsufficientCreditsException::forType();
            }
        }

        $attendance = $ticket->attendances()->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => $type->code,
        ]);

        if ($cost > 0) {
            $ticket->decrement('credits_balance', $cost);
        }

        return $attendance;
    }

    /**
     * Falta justificada: no descuenta saldo, reserva una clase y vence a
     * los 15 días calendario. Solo se permite una por pago y una pendiente.
     */
    private function registerJustification(Ticket $ticket, string $date): Attendance
    {
        // Verififica si existe alguna justificación pendiente para el ticket.
        if (Attendance::query()->pendingJustifications($ticket->id) > 0) {
            throw JustificationAlreadyPendingException::forTicket();
        }

        // Verifica tiene clases disponibles para reponer.
        if ($ticket->credits_balance < 1) {
            throw InsufficientCreditsException::forReservation();
        }

        $paymentDate = Payment::lastEligiblePaymentDate($ticket->student_id, $date);

        // Verifica si hay un pago vigente que permita justificar la falta.
        if ($paymentDate === null) {
            throw JustificationPaymentRequiredException::forDate();
        }

        // Verifica si ya existe una justificación en el ciclo del pago vigente. Regla de solo  poder tener una por pago.
        // Usamos la ultime fecha de pago con la fecha actual del dia.
        if (Attendance::query()->hasJustificationSince($ticket->id, $paymentDate, $date)) {
            throw JustificationAlreadyInCycleException::forPayment();
        }

        return $ticket->attendances()->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'expired_at' => Carbon::parse($date)->addDays(15)->toDateString(),
            'makeup_status' => 'pending',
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
            'record_kind' => 'session',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $justification->update(['makeup_status' => 'completed']);
        $ticket->decrement('credits_balance', 1);

        return $makeup;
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
        $expiredAt = $justification->expired_at->toDateString();

        if ($date > $expiredAt) {
            throw JustificationWindowException::dateAfterExpiration();
        }

        $deadline = Carbon::parse($expiredAt, self::TIMEZONE)
            ->setTime(self::DEADLINE_HOUR, 0);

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
        if ($mark->record_kind !== 'session') {
            throw AttendanceNotCorrectableException::forRecordKind();
        }

        if ($mark->attendance_type_code === 'R') {
            throw AttendanceNotCorrectableException::forMakeup();
        }

        if ($mark->attendance_type_code === 'J') {
            $resolved = $mark->makeup_status !== 'pending'
                || $mark->makeupResult()->exists();

            if ($resolved) {
                throw AttendanceNotCorrectableException::forResolvedJustification();
            }
        }
    }

    /**
     * Una marca que pasa a `J` debe cumplir las reglas de la falta
     * justificada: una pendiente, pago vigente y una por ciclo.
     */
    private function ensureJustificationCanBeCorrected(Ticket $ticket, Attendance $mark): void
    {
        if (Attendance::query()->pendingJustifications($ticket->id) > 0) {
            throw JustificationAlreadyPendingException::forTicket();
        }

        $date = $mark->date->toDateString();
        $paymentDate = Payment::lastEligiblePaymentDate($ticket->student_id, $date);

        if ($paymentDate === null) {
            throw JustificationPaymentRequiredException::forDate();
        }

        if (Attendance::query()->hasJustificationSince($ticket->id, $paymentDate, $date)) {
            throw JustificationAlreadyInCycleException::forPayment();
        }
    }

    /**
     * Clases que consume una marca según el catálogo (`credit_delta`).
     */
    private function creditCost(AttendanceType $type): int
    {
        return max(0, -$type->credit_delta);
    }
}
