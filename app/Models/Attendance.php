<?php

namespace App\Models;

use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Marca de asistencia o seguimiento de una justificación.
 * Pertenece al ticket del alumno, no directamente al alumno.
 */
#[Fillable([
    'ticket_id',
    'date',
    'record_kind',
    'attendance_type_code',
    'expired_at',
    'makeup_status',
    'makeup_attendance_id',
])]
class Attendance extends Model
{
    /** `session` = marca de clase; `followup` = resultado automático de una `J`. */
    public const RECORD_KINDS = ['session', 'followup'];

    /** Estados posibles de la reserva de una `J`. */
    public const MAKEUP_STATUSES = ['pending', 'completed', 'expired', 'cancelled'];

    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'expired_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Tipo de asistencia (`P`, `F`, `J`, `R`, `H`, `S`).
     *
     * @return BelongsTo<AttendanceType, $this>
     */
    public function attendanceType(): BelongsTo
    {
        return $this->belongsTo(AttendanceType::class, 'attendance_type_code', 'code');
    }

    /**
     * Resultado que resuelve esta `J` (`R` o `F` de seguimiento).
     *
     * @return HasOne<Attendance, $this>
     */
    public function makeupResult(): HasOne
    {
        return $this->hasOne(Attendance::class, 'makeup_attendance_id');
    }

    /**
     * `J` que resuelve esta `R` o `F` de seguimiento.
     *
     * @return BelongsTo<Attendance, $this>
     */
    public function resolvedMakeup(): BelongsTo
    {
        return $this->belongsTo(Attendance::class, 'makeup_attendance_id');
    }

    /**
     * Indica si el ticket ya tiene una marca de clase en la fecha indicada.
     */
    public function scopeAlreadyMarked(Builder $query, Ticket $ticket, string $date): bool
    {
        return $query->where('ticket_id', $ticket->id)
            ->whereDate('date', $date)
            ->where('record_kind', 'session')
            ->exists();
    }

    /**
     * Cantidad de faltas justificadas pendientes para un ticket.
     *
     * @return int
     */
    public function scopePendingJustifications(Builder $query, int $ticketId)
    {
        return $query->where('ticket_id', $ticketId)
            ->where('record_kind', 'session')
            ->where('attendance_type_code', 'J')
            ->where('makeup_status', 'pending')
            ->count();
    }

    /**
     * Indica si ya hay una `J` entre el pago vigente y la fecha de la falta.
     */
    public function scopeHasJustificationSince(Builder $query, int $ticketId, string $paidAt, string $date): bool
    {
        return $query->where('ticket_id', $ticketId)
            ->where('record_kind', 'session')
            ->where('attendance_type_code', 'J')
            ->whereDate('date', '>=', $paidAt)
            ->whereDate('date', '<=', $date)
            ->exists();
    }

    // Metodos estaticos.

    /**
     * Obtiene la justificación pendiente para una asistencia específica.
     */
    public static function pendingJustificationsForAttendance(int $ticketId, int $attendanceId): ?Attendance
    {
        return static::query()
            ->whereKey($attendanceId)
            ->where('ticket_id', $ticketId)
            ->where('record_kind', 'session')
            ->where('attendance_type_code', 'J')
            ->where('makeup_status', 'pending')
            ->first();
    }
}
