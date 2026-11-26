<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\Registration;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2a.3 — Edición de alumnos: visualización, cambio de grupo y validación.
 */
class StudentEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_shows_current_student_data(): void
    {
        $centro = Branch::factory()->centro()->create();
        $group = Group::factory()->for($centro)->create();
        $student = Student::factory()->forGroup($group)->create([
            'name' => 'Ana Quispe',
            'fee' => '95.50',
            'payment_day' => 7,
        ]);

        $this->get(route('students.edit', $student))
            ->assertOk()
            ->assertSee('Editar bailarín')
            ->assertSee('Ana Quispe')
            ->assertSee('95.50')
            ->assertSee('Día 7');
    }

    public function test_list_links_to_the_edit_form(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Ana Quispe']);

        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee(route('students.edit', $student));
    }

    public function test_update_changes_student_and_group_without_duplicating_registration(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $centroGroup = Group::factory()->for($centro)->create();
        $norteGroup = Group::factory()->for($norte)->create();
        $student = Student::factory()->forGroup($centroGroup)->create(['name' => 'Ana']);

        $response = $this->from(route('students.edit', $student))->put(route('students.update', $student), [
            'name' => 'Ana María',
            'branch_id' => $norte->id,
            'group_id' => $norteGroup->id,
            'fee' => '150.50',
            'payment_day' => 9,
            'is_promo' => '0',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success', 'Bailarín actualizado');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Ana María',
            'fee' => '150.50',
            'payment_day' => 9,
            'is_promo' => false,
        ]);
        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $norteGroup->id,
        ]);
        $this->assertSame(1, Registration::where('student_id', $student->id)->count());

        $student->refresh();
        $this->assertTrue($student->active);
        $this->assertNull($student->retired_at);
    }

    public function test_update_rejects_a_group_from_another_branch(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $centroGroup = Group::factory()->for($centro)->create();
        $norteGroup = Group::factory()->for($norte)->create();
        $student = Student::factory()->forGroup($centroGroup)->create(['name' => 'Ana']);

        $this->from(route('students.edit', $student))->put(route('students.update', $student), [
            'name' => 'Ana María',
            'branch_id' => $centro->id,
            'group_id' => $norteGroup->id,
            'fee' => '150.50',
            'payment_day' => 9,
            'is_promo' => '0',
        ])->assertRedirect(route('students.edit', $student))
            ->assertSessionHasErrors('group_id');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Ana']);
        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $centroGroup->id,
        ]);
    }

    public function test_update_validation_errors_do_not_persist(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Ana']);

        $this->from(route('students.edit', $student))->put(route('students.update', $student), [
            'name' => '',
            'branch_id' => '',
            'group_id' => '',
            'fee' => '',
            'payment_day' => 31,
        ])->assertRedirect(route('students.edit', $student))
            ->assertSessionHasErrors(['name', 'branch_id', 'group_id', 'fee', 'payment_day']);

        $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Ana']);
    }
}
