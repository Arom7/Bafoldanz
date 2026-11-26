<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Registration;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'fee' => '120.00',
            'payment_day' => fake()->numberBetween(1, 28),
            'is_promo' => false,
            'active' => true,
            'enrolled_at' => now()->startOfMonth()->toDateString(),
            'retired_at' => null,
        ];
    }

    /**
     * Alumno inscrito a un grupo (crea su registro en `registrations`).
     */
    public function forGroup(Group $group): static
    {
        return $this->afterCreating(function (Student $student) use ($group) {
            Registration::factory()->for($student)->forGroup($group)->create();
        });
    }

    /**
     * Alumno inscrito al primer grupo de una sucursal, opcionalmente
     * creando el tipo de grupo indicado si no existe.
     */
    public function forBranch(Branch $branch, string $groupTypeName = 'Juvenil Intermedio'): static
    {
        return $this->afterCreating(function (Student $student) use ($branch, $groupTypeName) {
            $type = GroupType::firstOrCreate(['name' => $groupTypeName]);
            $group = Group::firstOrCreate([
                'branch_id' => $branch->id,
                'group_type_id' => $type->id,
                'hour_start' => '17:00:00',
                'hour_end' => '18:00:00',
            ]);

            Registration::factory()->for($student)->forGroup($group)->create();
        });
    }

    /**
     * Alumno retirado.
     */
    public function retired(): static
    {
        return $this->state(fn () => [
            'active' => false,
            'retired_at' => now()->toDateString(),
            'is_promo' => false,
        ]);
    }

    /**
     * Alumno con promo (mensualidad personalizada).
     */
    public function promo(string $fee = '90.00'): static
    {
        return $this->state(fn () => [
            'is_promo' => true,
            'fee' => $fee,
        ]);
    }
}
