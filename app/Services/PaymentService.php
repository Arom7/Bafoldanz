<?php

namespace App\Services;

use App\Exceptions\PaymentAlreadyRegisteredException;
use App\Exceptions\PaymentMonthNotAllowedException;
use App\Exceptions\StudentNotActiveException;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso del módulo Pagos. Las consultas y reglas viven aquí;
 * los controladores se mantienen delgados (ver docs/02-arquitectura.md).
 */
class PaymentService
{
    public const TIMEZONE = 'America/La_Paz';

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

            $month = Carbon::createFromFormat('!Y-m', $data['month'], self::TIMEZONE);
            $currentMonth = Carbon::now(self::TIMEZONE)->startOfMonth();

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
                'paid_at' => Carbon::now(self::TIMEZONE)->toDateString(),
                'received_by' => (int) config('payments.received_by_id'),
            ]);

            $ticket->increment('credits_balance', Ticket::RENEWAL_CREDITS);

            return $payment;
        });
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
