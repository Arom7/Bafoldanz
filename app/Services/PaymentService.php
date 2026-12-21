<?php

namespace App\Services;

use App\Exceptions\PaymentAlreadyRegisteredException;
use App\Exceptions\PaymentAlreadyVoidedException;
use App\Exceptions\PaymentMonthNotAllowedException;
use App\Exceptions\StudentNotActiveException;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso del módulo Pagos. Las consultas y reglas viven aquí;
 * los controladores se mantienen delgados (ver docs/02-arquitectura.md).
 */
class PaymentService
{
    /**
     * Tamaño fijo de página del listado de pagos.
     */
    public const PER_PAGE = 10;

    public function __construct(
        private readonly StudentService $students,
    ) {}

    /**
     * Mes de trabajo (`YYYY-MM`) para consultas de pagos: si no se indica,
     * usa el mes actual en La Paz.
     */
    public function resolveMonth(?string $month = null): string
    {
        if ($month === null || $month === '') {
            $month = Carbon::now(config('app.timezone'))->format('Y-m');
        }

        return $this->parseMonth($month)->format('Y-m');
    }

    /**
     * Alumnos relevantes del mes con su estado Pagado/Pendiente, filtros,
     * orden y paginación resueltos en backend.
     *
     * Un alumno es Pagado si su ticket tiene un pago vigente del mes. Es
     * Pendiente si está activo, tiene ticket y el mes cae dentro de su
     * ventana de cobro. Un alumno retirado sin pago del mes no aparece.
     *
     * @param  array{month?: string|null, search?: string|null, status?: string|null, branch_id?: int|string|null, group_id?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Student>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $month = $this->resolveMonth($filters['month'] ?? null);
        $monthStart = $this->parseMonth($month)->toDateString();
        $monthEnd = $this->parseMonth($month)->endOfMonth()->toDateString();

        $paidExists = $this->paidExists($monthStart);
        $pendingCandidate = $this->pendingCandidate($monthStart, $monthEnd);

        $status = $filters['status'] ?? null;

        return Student::query()
            ->with(['registration.group.branch', 'registration.group.groupType'])
            ->addSelect([
                'payment_status' => DB::table('payments')
                    ->selectRaw("'paid'")
                    ->join('tickets', 'tickets.id', '=', 'payments.ticket_id')
                    ->whereColumn('tickets.student_id', 'students.id')
                    ->whereNull('payments.voided_at')
                    ->whereDate('payments.month', $monthStart)
                    ->limit(1),
                'last_paid_month' => DB::table('payments')
                    ->selectRaw('MAX(payments.month)')
                    ->join('tickets', 'tickets.id', '=', 'payments.ticket_id')
                    ->whereColumn('tickets.student_id', 'students.id')
                    ->whereNull('payments.voided_at'),
            ])
            ->when($status === 'paid', function ($query) use ($paidExists): void {
                $query->whereExists($paidExists);
            })
            ->when($status === 'pending', function ($query) use ($paidExists, $pendingCandidate): void {
                $query->whereNotExists($paidExists)->where($pendingCandidate);
            })
            ->when(! in_array($status, ['paid', 'pending'], true), function ($query) use ($paidExists, $pendingCandidate): void {
                $query->where(function ($relevant) use ($paidExists, $pendingCandidate): void {
                    $relevant->whereExists($paidExists)->orWhere($pendingCandidate);
                });
            })
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->when($filters['branch_id'] ?? null, function ($query, int|string $branchId): void {
                $query->whereHas('registration.group', function ($group) use ($branchId): void {
                    $group->where('branch_id', $branchId);
                });
            })
            ->when($filters['group_id'] ?? null, function ($query, int|string $groupId): void {
                $query->whereHas('registration', function ($registration) use ($groupId): void {
                    $registration->where('group_id', $groupId);
                });
            })
            ->orderBy('name')
            ->paginate(self::PER_PAGE, ['*'], 'page', (int) ($filters['page'] ?? 1))
            ->withQueryString()
            ->through(function (Student $student): Student {
                $student->setAttribute(
                    'payment_status',
                    $student->getAttribute('payment_status') === 'paid' ? 'paid' : 'pending',
                );

                $lastPaidMonth = $student->getAttribute('last_paid_month');
                $student->setAttribute(
                    'last_paid_month',
                    $lastPaidMonth !== null ? Carbon::parse($lastPaidMonth)->format('Y-m') : null,
                );

                return $student;
            });
    }

    /**
     * Resumen del mes: cantidad de pagos vigentes, alumnos pendientes y
     * monto recaudado. Los pagos anulados no suman en ningún total.
     *
     * @return array{paid: int, pending: int, collected: string}
     */
    public function monthSummary(?string $month = null): array
    {
        $month = $this->resolveMonth($month);
        $monthStart = $this->parseMonth($month)->toDateString();
        $monthEnd = $this->parseMonth($month)->endOfMonth()->toDateString();

        $totals = Payment::query()
            ->active()
            ->inMonth($month)
            ->selectRaw('COUNT(*) as paid_count, COALESCE(SUM(amount), 0) as collected')
            ->first();

        $pending = Student::query()
            ->whereNotExists($this->paidExists($monthStart))
            ->where($this->pendingCandidate($monthStart, $monthEnd))
            ->count();

        return [
            'paid' => (int) ($totals->paid_count ?? 0),
            'pending' => $pending,
            'collected' => number_format((float) ($totals->collected ?? 0), 2, '.', ''),
        ];
    }

    /**
     * Últimos pagos vigentes para el historial reciente del listado.
     *
     * @return Collection<int, Payment>
     */
    public function recentPayments(int $limit = 30): Collection
    {
        return Payment::query()
            ->active()
            ->with(['ticket.student', 'receivedBy'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Subconsulta de existencia de pago vigente del alumno en el mes.
     */
    private function paidExists(string $monthStart): Closure
    {
        return function ($query) use ($monthStart): void {
            $query->selectRaw('1')
                ->from('payments')
                ->join('tickets', 'tickets.id', '=', 'payments.ticket_id')
                ->whereColumn('tickets.student_id', 'students.id')
                ->whereNull('payments.voided_at')
                ->whereDate('payments.month', $monthStart);
        };
    }

    /**
     * Condición de alumno activo con ticket y mes dentro de su ventana de
     * cobro (límites de mes, sin prorrateo).
     */
    private function pendingCandidate(string $monthStart, string $monthEnd): Closure
    {
        return function ($query) use ($monthStart, $monthEnd): void {
            $query->where('active', true)
                ->where('enrolled_at', '<=', $monthEnd)
                ->where(function ($retired) use ($monthStart): void {
                    $retired->whereNull('retired_at')
                        ->orWhere('retired_at', '>=', $monthStart);
                })
                ->whereHas('ticket');
        };
    }

    /**
     * Alumnos activos con ticket para el selector del formulario de pago.
     *
     * @return Collection<int, Student>
     */
    public function registerableStudents(): Collection
    {
        return Student::query()
            ->active()
            ->whereHas('ticket')
            ->with(['ticket', 'registration.group.branch', 'registration.group.groupType'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Registra una mensualidad y renueva el ticket del alumno en una sola
     * transacción. El monto sale de la mensualidad vigente del alumno.
     *
     * @param  array{ticket_id: int|string, month: string, method: string}  $data
     */
    public function register(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $ticket = Ticket::query()
                ->with('student')
                ->lockForUpdate()
                ->findOrFail($data['ticket_id']);

            $student = $ticket->student;

            if ($student === null || ! $student->active) {
                throw StudentNotActiveException::forPayment();
            }

            $month = $this->parseMonth($data['month']);
            $currentMonth = Carbon::now(config('app.timezone'))->startOfMonth();

            if ($month->greaterThan($currentMonth)) {
                throw PaymentMonthNotAllowedException::future();
            }

            if (! $this->monthWithinCollectionWindow($student, $month)) {
                throw PaymentMonthNotAllowedException::outsideWindow();
            }

            $alreadyRegistered = Payment::query()
                ->active()
                ->where('ticket_id', $ticket->id)
                ->inMonth($month->format('Y-m'))
                ->exists();

            if ($alreadyRegistered) {
                throw PaymentAlreadyRegisteredException::forMonth();
            }

            $payment = $ticket->payments()->create([
                'month' => $month->toDateString(),
                'amount' => $student->fee,
                'method' => $data['method'],
                'paid_at' => Carbon::now(config('app.timezone'))->toDateString(),
                'received_by' => (int) config('payments.received_by_id'),
            ]);

            $ticket->increment('credits_balance', Ticket::RENEWAL_CREDITS);

            return $payment;
        });
    }

    /**
     * Anula un pago vigente con auditoría y aplica sus efectos de dominio en
     * una sola transacción: saldo del ticket en 0, `J` pendiente cancelada sin
     * generar `F` y baja del alumno.
     */
    public function void(Payment $payment, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $reason): Payment {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->voided_at !== null) {
                throw PaymentAlreadyVoidedException::forPayment();
            }

            $ticket = Ticket::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->ticket_id);

            $student = Student::withTrashed()
                ->lockForUpdate()
                ->findOrFail($ticket->student_id);

            $now = Carbon::now(config('app.timezone'));
            $reason = $reason !== null ? trim($reason) : null;

            $lockedPayment->update([
                'voided_at' => $now,
                'voided_by' => (int) config('payments.received_by_id'),
                'void_reason' => $reason !== '' ? $reason : null,
            ]);

            $this->students->retireStudent($student, $ticket, $now);

            return $lockedPayment;
        });
    }

    /**
     * Interpreta un mes `YYYY-MM` en la zona horaria de negocio y lo devuelve
     * como primer día del mes a las 00:00.
     */
    private function parseMonth(string $month): Carbon
    {
        return Carbon::createFromFormat('!Y-m', $month, config('app.timezone'))->startOfMonth();
    }

    /**
     * Un mes está dentro de la ventana de cobro si no termina antes del alta
     * (o reactivación) y no empieza después del retiro del alumno.
     */
    private function monthWithinCollectionWindow(Student $student, Carbon $month): bool
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth()->startOfDay();

        if ($student->enrolled_at === null || $student->enrolled_at->greaterThan($monthEnd)) {
            return false;
        }

        return $student->retired_at === null || $student->retired_at->greaterThanOrEqualTo($monthStart);
    }
}
