<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Casos de uso del módulo Tickets: listado con saldo/estado y detalle
 * con el historial de marcas del ticket.
 */
class TicketService
{
    /**
     * Tamaño fijo de página del listado (misma decisión que alumnos).
     */
    public const PER_PAGE = 10;

    /**
     * Listado paginado de tickets con búsqueda por alumno y estado.
     *
     * @param  array{search?: string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, Ticket>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Ticket::query()
            ->select('tickets.*')
            ->join('students', 'students.id', '=', 'tickets.student_id')
            ->with([
                'student:id,name,active,retired_at',
                'student.registration.group.branch:id,name',
                'student.registration.group.groupType:id,name',
            ])
            ->withCount([
                'attendances as pending_justifications_count' => fn (Builder $query) => $query
                    ->where('record_kind', 'session')
                    ->where('attendance_type_code', 'J')
                    ->where('makeup_status', 'pending'),
            ])
            ->whereNull('students.deleted_at')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where('students.name', 'like', '%'.$search.'%');
            })
            ->when(($filters['status'] ?? null) === 'active', function (Builder $query): void {
                $query->where('students.active', true);
            })
            ->when(($filters['status'] ?? null) === 'retired', function (Builder $query): void {
                $query->where('students.active', false);
            })
            ->orderBy('students.name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Detalle del ticket con alumno, grupo y todas sus marcas.
     */
    public function detail(Ticket $ticket): Ticket
    {
        return $ticket
            ->load([
                'student.registration.group.branch:id,name',
                'student.registration.group.groupType:id,name',
                'attendances' => fn ($query) => $query
                    ->with(['attendanceType:code,name,credit_delta', 'resolvedMakeup:id,date,attendance_type_code'])
                    ->orderByDesc('date')
                    ->orderByDesc('id'),
            ])
            ->loadCount([
                'attendances as pending_justifications_count' => fn (Builder $query) => $query
                    ->where('record_kind', 'session')
                    ->where('attendance_type_code', 'J')
                    ->where('makeup_status', 'pending'),
            ]);
    }
}
