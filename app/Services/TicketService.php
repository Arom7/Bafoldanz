<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/**
 * Casos de uso del módulo Tickets: detalle con el historial de marcas
 * del ticket.
 */
class TicketService
{
    /**
     * Detalle del ticket con alumno, grupo y todas sus marcas.
     *
     * Además de las relaciones, expone las cifras derivadas que usa la grilla
     * de clases: quedan calculadas aquí para que Blade solo las presente.
     */
    public function detail(Ticket $ticket): Ticket
    {
        $ticket->load([
            'student.registration.group.branch:id,name',
            'student.registration.group.groupType:id,name',
            'attendances' => fn ($query) => $query
                ->with(['attendanceType:code,name,credit_delta', 'resolvedMakeup:id,date,attendance_type_code'])
                ->orderByDesc('date')
                ->orderByDesc('id'),
        ]);

        $ticket->loadCount([
            'attendances as pending_justifications_count' => fn (Builder $query) => $query
                ->where('record_kind', 'session')
                ->where('attendance_type_code', 'J')
                ->where('makeup_status', 'pending'),
        ]);

        $pending = (int) $ticket->pending_justifications_count;

        // Una clase usada es una marca que descontó saldo. La suma de usadas
        // más el saldo actual da el total cargado al ticket; así no se fija un
        // número mágico de clases ni se rompe si el saldo cambia por renovación.
        $used = $ticket->attendances
            ->filter(fn ($attendance): bool => (int) ($attendance->attendanceType?->credit_delta ?? 0) < 0)
            ->count();

        $ticket->setAttribute('available_credits', max(0, $ticket->credits_balance - $pending));
        $ticket->setAttribute('used_credits', $used);
        $ticket->setAttribute('total_credits', $used + $ticket->credits_balance);

        return $ticket;
    }
}
