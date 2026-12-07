<?php

namespace App\Services;

use App\Exceptions\AttendanceAlreadyMarkedException;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\JustificationAlreadyInCycleException;
use App\Exceptions\JustificationAlreadyPendingException;
use App\Exceptions\JustificationNotPendingException;
use App\Exceptions\JustificationPaymentRequiredException;
use App\Exceptions\JustificationWindowException;
use App\Models\Attendance;
use App\Models\AttendanceType;
use App\Models\Payment;
use App\Models\Ticket;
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
     * Clases que consume una marca según el catálogo (`credit_delta`).
     */
    private function creditCost(AttendanceType $type): int
    {
        return max(0, -$type->credit_delta);
    }
}
