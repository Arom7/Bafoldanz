<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Alumno ("bailarín" en la UI). No guarda sucursal ni grupo:
 * ambos se obtienen a través de su inscripción.
 */
#[Fillable(['name', 'fee', 'payment_day', 'is_promo', 'active', 'enrolled_at', 'retired_at'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fee' => 'decimal:2',
            'payment_day' => 'integer',
            'is_promo' => 'boolean',
            'active' => 'boolean',
            'enrolled_at' => 'date',
            'retired_at' => 'date',
        ];
    }

    /**
     * Inscripción actual del alumno (una sola por alumno).
     *
     * @return HasOne<Registration, $this>
     */
    public function registration(): HasOne
    {
        return $this->hasOne(Registration::class);
    }

    /**
     * Grupo actual del alumno, derivado de su inscripción.
     */
    protected function group(): Attribute
    {
        return Attribute::get(fn () => $this->registration?->group);
    }

    /**
     * Sucursal del alumno, derivada de su grupo.
     */
    protected function branch(): Attribute
    {
        return Attribute::get(fn () => $this->group?->branch);
    }

    /**
     * Pagos realizados sobre el ticket del alumno.
     *
     * @return HasManyThrough<Payment, Ticket, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Ticket::class);
    }

    /**
     * Ticket de clases del alumno (uno por alumno).
     *
     * @return HasOne<Ticket, $this>
     */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    /**
     * Asistencias del alumno a través de su ticket.
     *
     * @return HasManyThrough<Attendance, Ticket, $this>
     */
    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(Attendance::class, Ticket::class);
    }

    /**
     * Alumnos activos (no retirados).
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * Filtros comunes de listados: búsqueda por nombre, sucursal y grupo.
     * La sucursal y el grupo se derivan de la inscripción del alumno.
     *
     * @param  Builder<self>  $query
     * @param  array{search?: string|null, branch_id?: int|string|null, group_id?: int|string|null}  $filters
     */
    public function scopeApplyListingFilters(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where('name', 'like', '%'.$search.'%');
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
            });
    }

    /**
     * Alumnos retirados.
     *
     * @param  Builder<self>  $query
     */
    public function scopeRetired(Builder $query): void
    {
        $query->where('active', false);
    }
}
