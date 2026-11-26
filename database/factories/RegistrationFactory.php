<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Registration;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'group_id' => Group::factory(),
        ];
    }

    /**
     * Inscripción de un alumno existente a un grupo existente.
     */
    public function forGroup(Group $group): static
    {
        return $this->state(fn () => ['group_id' => $group->id]);
    }
}
