<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['ticket_id', 'month', 'amount', 'method', 'paid_at', 'received_by', 'voided_at', 'voided_by', 'void_reason'])]
class Payment extends Model
{
    /**
     * Métodos de cobro válidos en v1 (enum de la base de datos).
     */
    public const METHODS = ['Efectivo', 'Pago por QR'];

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * `month` se guarda como DATE (primer día del mes) y se
     * lee/escribe en la app como `YYYY-MM`.
     */
    protected function month(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null
                ? Carbon::parse($value)->format('Y-m')
                : null,
            set: fn (string $value) => [
                'month' => Carbon::parse(
                    strlen($value) === 7 ? $value.'-01' : $value,
                )->startOfDay()->toDateString(),
            ],
        );
    }

    /**
     * @return BelongsTo<Ticket, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Directora que cobró (obligatoria).
     *
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Directora que anuló el pago, si corresponde.
     *
     * @return BelongsTo<User, $this>
     */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * Pagos vigentes (no anulados).
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    /**
     * Pagos cuyo `month` corresponde al mes indicado (`YYYY-MM`).
     *
     * @param  Builder<self>  $query
     */
    public function scopeInMonth(Builder $query, string $month): void
    {
        $query->whereDate(
            'month',
            Carbon::parse(strlen($month) === 7 ? $month.'-01' : $month)
                ->startOfMonth()
                ->toDateString(),
        );
    }

    /**
     * Fecha del último pago vigente con `paid_at` anterior o igual a la falta.
     *
     * No se implementa como scope porque Eloquent convierte un retorno `null`
     * del scope en el propio query builder; aquí el `null` es un resultado
     * de dominio válido (no hay pago elegible).
     */
    public static function lastEligiblePaymentDate(int $ticketId, string $date): ?string
    {
        $payment = static::query()
            ->where('ticket_id', $ticketId)
            ->whereNull('voided_at')
            ->whereDate('paid_at', '<=', $date)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->first();

        return $payment?->paid_at->toDateString();
    }
}
