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
    /** Marca de clase registrada en el pase de lista. */
    public const RECORD_SESSION = 'session';

    /** Resultado automático que resuelve una `J`. */
    public const RECORD_FOLLOWUP = 'followup';

    /** `session` = marca de clase; `followup` = resultado automático de una `J`. */
    public const RECORD_KINDS = [self::RECORD_SESSION, self::RECORD_FOLLOWUP];

    /** Reserva de una `J` todavía sin resolver. */
    public const MAKEUP_PENDING = 'pending';

    /** Reserva de una `J` resuelta por una reposición o seguimiento. */
    public const MAKEUP_COMPLETED = 'completed';

    public const MAKEUP_EXPIRED = 'expired';

    public const MAKEUP_CANCELLED = 'cancelled';

    /** Estados posibles de la reserva de una `J`. */
    public const MAKEUP_STATUSES = [
        self::MAKEUP_PENDING,
        self::MAKEUP_COMPLETED,
        self::MAKEUP_EXPIRED,
        self::MAKEUP_CANCELLED,
    ];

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
     * Restringe a las marcas de clase del ticket en la fecha indicada.
     */
    public function scopeForTicketOnDate(Builder $query, Ticket $ticket, string $date): Builder
    {
        return $query->where('ticket_id', $ticket->id)
            ->whereDate('date', $date)
            ->where('record_kind', self::RECORD_SESSION);
    }

    /**
     * Restringe a las faltas justificadas pendientes de un ticket.
     */
    public function scopePendingJustifications(Builder $query, int $ticketId): Builder
    {
        return $query->where('ticket_id', $ticketId)
            ->where('record_kind', self::RECORD_SESSION)
            ->where('attendance_type_code', AttendanceType::CODE_JUSTIFIED)
            ->where('makeup_status', self::MAKEUP_PENDING);
    }

    /**
     * Restringe a las `J` entre el pago vigente y la fecha de la falta.
     */
    public function scopeJustificationsSince(Builder $query, int $ticketId, string $paidAt, string $date): Builder
    {
        return $query->where('ticket_id', $ticketId)
            ->where('record_kind', self::RECORD_SESSION)
            ->where('attendance_type_code', AttendanceType::CODE_JUSTIFIED)
            ->whereDate('date', '>=', $paidAt)
            ->whereDate('date', '<=', $date);
    }

    // Metodos estaticos.

    /**
     * Obtiene la justificación pendiente para una asistencia específica.
     */
    public static function pendingJustificationsForAttendance(int $ticketId, int $attendanceId): ?Attendance
    {
        return static::query()
            ->whereKey($attendanceId)
            ->pendingJustifications($ticketId)
            ->first();
    }
}
