<?php

namespace Database\Factories;

use App\Models\GroupType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupType>
 */
class GroupTypeFactory extends Factory
{
    protected $model = GroupType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Infantil',
                'Juvenil Intermedio',
                'Juvenil Avanzado',
            ]),
        ];
    }
}
