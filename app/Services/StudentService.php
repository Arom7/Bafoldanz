<?php

namespace App\Services;

use App\Models\Attendance;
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
 * Casos de uso del módulo Alumnos. La lógica de consulta vive aquí;
 * los controladores se mantienen delgados (ver docs/02-arquitectura.md).
 */
class StudentService
{
    /**
     * Tamaño fijo de página del listado (decisión v1).
     */
    public const PER_PAGE = 10;

    /** Días calendario sin actividad antes de la baja automática. */
    private const INACTIVITY_DAYS = 15;

    /** Hora del corte diario (America/La_Paz). */
    private const DEADLINE_HOUR = 21;

    private const TIMEZONE = 'America/La_Paz';

    /**
     * Listado paginado con filtros y orden resueltos en backend.
     *
     * @param  array{search?: string|null, status?: string|null, branch_id?: int|string|null, group_id?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Student::query()
            ->with(['registration.group.branch', 'registration.group.groupType'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when(($filters['status'] ?? null) === 'active', function (Builder $query): void {
                $query->active();
            })
            ->when(($filters['status'] ?? null) === 'retired', function (Builder $query): void {
                $query->retired();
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
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Catálogos usados por los filtros del listado.
     *
     * Los grupos del listado incluyen activos e inactivos que tengan
     * inscripciones, para no perder alumnos retirados. Se filtran por sede
     * cuando el listado ya tiene una seleccionada.
     *
     * @return array{branches: Collection<int, Branch>, groups: Collection<int, Group>}
     */
    public function filterOptions(int|string|null $branchId = null): array
    {
        return [
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'groups' => Group::query()
                ->when($branchId, function (Builder $query, int|string $branchId): void {
                    $query->where('branch_id', $branchId);
                })
                ->whereHas('registrations')
                ->with(['branch:id,name', 'groupType:id,name'])
                ->orderBy('branch_id')
                ->orderBy('hour_start')
                ->get(['id', 'branch_id', 'group_type_id', 'hour_start', 'hour_end']),
        ];
    }

    /**
     * Grupos activos para los selectores de alta, edición y reactivación.
     *
     * @return Collection<int, Group>
     */
    public function activeGroups(): Collection
    {
        return Group::query()
            ->active()
            ->with(['branch:id,name,default_fee', 'groupType:id,name'])
            ->orderBy('branch_id')
            ->orderBy('hour_start')
            ->get(['id', 'branch_id', 'group_type_id', 'hour_start', 'hour_end']);
    }

    /**
     * Alta de un alumno con su inscripción y su ticket en una sola transacción.
     *
     * @param  array{name: string, group_id: int|string, fee: int|float|string, payment_day: int|string, is_promo?: bool|int|string|null}  $data
     */
    public function create(array $data): Student
    {
        return DB::transaction(function () use ($data): Student {
            $student = Student::create(array_merge($this->studentAttributes($data), [
                'active' => true,
                'enrolled_at' => now()->toDateString(),
                'retired_at' => null,
            ]));

            $student->registration()->create([
                'group_id' => $data['group_id'],
            ]);

            $student->ticket()->create([
                'credits_balance' => Ticket::INITIAL_CREDITS,
            ]);

            return $student;
        });
    }

    /**
     * Actualiza un alumno y el grupo de su inscripción sin duplicarla.
     * El estado (active, enrolled_at, retired_at) no se modifica aquí.
     *
     * @param  array{name: string, group_id: int|string, fee: int|float|string, payment_day: int|string, is_promo?: bool|int|string|null}  $data
     */
    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            $student->update($this->studentAttributes($data));

            $this->syncRegistration($student, $data['group_id']);

            return $student;
        });
    }

    /**
     * Retiro o reactivación de un alumno en una sola transacción.
     * Si ya está en el estado solicitado, no modifica los datos.
     *
     * @param  array{action: string, fee?: int|float|string, group_id?: int|string, payment_day?: int|string, is_promo?: bool|int|string|null}  $data
     */
    public function toggle(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data): Student {
            if ($data['action'] === 'retire') {
                if ($student->active) {
                    $student->update([
                        'active' => false,
                        'is_promo' => false,
                        'retired_at' => now()->toDateString(),
                    ]);
                }

                return $student;
            }

            if ($student->active) {
                return $student;
            }

            $student->update(array_merge($this->studentAttributes($data), [
                'active' => true,
                'enrolled_at' => now()->toDateString(),
                'retired_at' => null,
            ]));

            $this->syncRegistration($student, $data['group_id']);

            return $student;
        });
    }

    /**
     * Baja automática por inactividad: retira a los alumnos activos que no
     * registraron una marca de clase ni una renovación en 15 días calendario.
     *
     * Las `F` de seguimiento no cuentan como actividad. La baja deja el saldo
     * del ticket en 0 y cancela una `J` pendiente sin generar seguimiento.
     * Es idempotente: un alumno ya retirado no se vuelve a procesar.
     *
     * @return int Cantidad de alumnos dados de baja.
     */
    public function retireInactiveStudents(?Carbon $now = null): int
    {
        $now ??= Carbon::now(self::TIMEZONE);

        $students = Student::query()
            ->active()
            ->whereHas('ticket')
            ->get();

        $retired = 0;

        foreach ($students as $student) {
            if ($this->retireIfInactive($student, $now)) {
                $retired++;
            }
        }

        return $retired;
    }

    /**
     * Retira a un alumno si ya venció su plazo de inactividad.
     * Revalida el estado dentro de la transacción para tolerar ejecuciones
     * concurrentes o un reintento del scheduler.
     */
    private function retireIfInactive(Student $student, Carbon $now): bool
    {
        if (! $this->inactivityDeadlineReached($student, $now)) {
            return false;
        }

        return DB::transaction(function () use ($student, $now): bool {
            $locked = Student::query()->lockForUpdate()->find($student->id);

            if ($locked === null || ! $locked->active) {
                return false;
            }

            $ticket = Ticket::query()
                ->where('student_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                return false;
            }

            // El ticket queda bloqueado antes de recalcular: una marca
            // concurrente que reinicie el plazo ya estará visible aquí.
            $locked->setRelation('ticket', $ticket);

            if (! $this->inactivityDeadlineReached($locked, $now)) {
                return false;
            }

            // Una `J` pendiente se cancela al retirar; nunca genera `F`.
            Attendance::query()
                ->pendingJustifications($ticket->id)
                ->update(['makeup_status' => Attendance::MAKEUP_CANCELLED]);

            $ticket->update(['credits_balance' => 0]);

            $locked->update([
                'active' => false,
                'is_promo' => false,
                'retired_at' => $now->toDateString(),
            ]);

            return true;
        });
    }

    /**
     * Indica si el alumno cumplió 15 días sin una marca de clase ni una
     * renovación, contados desde la última actividad (o desde su alta).
     */
    private function inactivityDeadlineReached(Student $student, Carbon $now): bool
    {
        $deadline = Carbon::parse($this->lastActivityDate($student), self::TIMEZONE)
            ->addDays(self::INACTIVITY_DAYS)
            ->setTime(self::DEADLINE_HOUR, 0);

        return $now->greaterThanOrEqualTo($deadline);
    }

    /**
     * Fecha de la última actividad que reinicia el plazo: la marca de clase
     * más reciente, el pago vigente más reciente o `enrolled_at` (alta o
     * reactivación). Nunca usa las `F` de seguimiento.
     */
    private function lastActivityDate(Student $student): string
    {
        $lastSession = Attendance::query()
            ->where('ticket_id', $student->ticket?->id)
            ->where('record_kind', Attendance::RECORD_SESSION)
            ->max('date');

        $lastPayment = Payment::query()
            ->where('student_id', $student->id)
            ->whereNull('voided_at')
            ->max('paid_at');

        return collect([
            $student->enrolled_at?->toDateString(),
            $lastSession,
            $lastPayment,
        ])->filter()->max()
            ?? Carbon::now(self::TIMEZONE)->toDateString();
    }

    /**
     * Normaliza los campos editables que comparten alta, edición y reactivación.
     * `name` solo llega en alta y edición.
     *
     * @param  array{fee: int|float|string, payment_day: int|string, is_promo?: bool|int|string|null, name?: string}  $data
     * @return array{fee: int|float|string, payment_day: int, is_promo: bool, name?: string}
     */
    private function studentAttributes(array $data): array
    {
        $attributes = [
            'fee' => $data['fee'],
            'payment_day' => (int) $data['payment_day'],
            'is_promo' => filter_var($data['is_promo'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];

        if (array_key_exists('name', $data)) {
            $attributes['name'] = $data['name'];
        }

        return $attributes;
    }

    /**
     * Reutiliza la inscripción existente para no duplicarla.
     */
    private function syncRegistration(Student $student, int|string $groupId): void
    {
        $registration = $student->registration;

        if ($registration) {
            $registration->update(['group_id' => $groupId]);

            return;
        }

        $student->registration()->create(['group_id' => $groupId]);
    }
}
