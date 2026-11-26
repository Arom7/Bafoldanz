<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    protected $model = Branch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'default_fee' => fake()->randomElement(['60.00', '90.00', '120.00']),
        ];
    }

    /**
     * Sucursal Centro con su fee canónico del seeder.
     */
    public function centro(): static
    {
        return $this->state(fn () => [
            'name' => 'Centro',
            'default_fee' => '120.00',
        ]);
    }

    /**
     * Sucursal Norte con su fee canónico del seeder.
     */
    public function norte(): static
    {
        return $this->state(fn () => [
            'name' => 'Norte',
            'default_fee' => '60.00',
        ]);
    }
}
