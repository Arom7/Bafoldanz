<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => '120.00',
            'method' => fake()->randomElement(Payment::METHODS),
            'paid_at' => now()->toDateString(),
            'received_by' => User::factory(),
            'voided_at' => null,
            'voided_by' => null,
            'void_reason' => null,
        ];
    }

    /**
     * Pago anulado (auditoría con motivo).
     */
    public function voided(string $reason = 'Registrado por error'): static
    {
        return $this->state(fn () => [
            'voided_at' => now(),
            'voided_by' => User::factory(),
            'void_reason' => $reason,
        ]);
    }

    /**
     * Pago cobrado en efectivo.
     */
    public function efectivo(): static
    {
        return $this->state(fn () => ['method' => 'Efectivo']);
    }

    /**
     * Pago cobrado por QR.
     */
    public function qr(): static
    {
        return $this->state(fn () => ['method' => 'Pago por QR']);
    }
}
