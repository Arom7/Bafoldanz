<?php

namespace Database\Factories;

use App\Models\Movement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movement>
 */
class MovementFactory extends Factory
{
    protected $model = Movement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'concept' => fake()->sentence(3),
            'amount' => '50.00',
            'director_id' => null,
            'date' => now()->toDateString(),
            'created_by' => User::factory(),
            'voided_at' => null,
            'voided_by' => null,
            'void_reason' => null,
        ];
    }

    /**
     * Salida atribuida a una directora (dato informativo).
     */
    public function byDirector(?User $director = null): static
    {
        return $this->state(fn () => [
            'director_id' => $director?->id ?? User::factory(),
        ]);
    }

    /**
     * Salida anulada (auditoría con motivo).
     */
    public function voided(string $reason = 'Registrada por error'): static
    {
        return $this->state(fn () => [
            'voided_at' => now(),
            'voided_by' => User::factory(),
            'void_reason' => $reason,
        ]);
    }
}
