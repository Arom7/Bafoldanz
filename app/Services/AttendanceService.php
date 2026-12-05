<?php

namespace App\Services;

use App\Exceptions\AttendanceAlreadyMarkedException;
use App\Exceptions\InsufficientCreditsException;
use App\Models\Attendance;
use App\Models\AttendanceType;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Casos de uso de asistencia: registro de marcas y control del saldo
 * del ticket. Las reglas de `J` y `R` se agregan en sus propios slices.
 */
class AttendanceService
{
    /**
     * Registra una marca de clase y descuenta la clase del ticket en una
     * sola transacción, bloqueando el ticket para evitar carreras.
     *
     * @param  array{ticket_id: int|string, date: string, attendance_type_code: string}  $data
     */
    public function register(array $data): Attendance
    {
        return DB::transaction(function () use ($data): Attendance {
            $ticket = Ticket::query()->lockForUpdate()->findOrFail($data['ticket_id']);

            $type = AttendanceType::query()->findOrFail($data['attendance_type_code']);

            $alreadyMarked = Attendance::query()->alreadyMarked($ticket, $data['date']);

            if ($alreadyMarked) {
                throw AttendanceAlreadyMarkedException::forDate();
            }

            $cost = $this->creditCost($type);

            if ($ticket->credits_balance < $cost) {
                throw InsufficientCreditsException::forType();
            }

            $attendance = $ticket->attendances()->create([
                'date' => $data['date'],
                'record_kind' => 'session',
                'attendance_type_code' => $type->code,
            ]);

            if ($cost > 0) {
                $ticket->decrement('credits_balance', $cost);
            }

            return $attendance;
        });
    }

    /**
     * Clases que consume una marca según el catálogo (`credit_delta`).
     */
    private function creditCost(AttendanceType $type): int
    {
        return max(0, -$type->credit_delta);
    }
}
