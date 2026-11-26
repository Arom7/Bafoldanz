<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'group_type_id' => GroupType::factory(),
            'hour_start' => '16:00:00',
            'hour_end' => '17:00:00',
            'is_active' => true,
        ];
    }

    /**
     * Grupo inactivo.
     */
    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /**
     * Horario explícito del grupo.
     */
    public function schedule(string $start, string $end): static
    {
        return $this->state(fn () => [
            'hour_start' => $start,
            'hour_end' => $end,
        ]);
    }
}
