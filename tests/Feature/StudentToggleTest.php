<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\Registration;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2a.4 — Retiro y reactivación de alumnos.
 */
class StudentToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_retire_sets_flags_and_keeps_the_student(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->promo('90.00')->create([
            'name' => 'Ana',
            'enrolled_at' => '2026-01-15',
        ]);

        $response = $this->from(route('students.index'))->patch(route('students.toggle', $student), [
            'action' => 'retire',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success', 'Bailarín retirado');

        $student->refresh();
        $this->assertFalse($student->active);
        $this->assertFalse($student->is_promo);
        $this->assertSame(now()->toDateString(), $student->retired_at->toDateString());
        $this->assertSame('2026-01-15', $student->enrolled_at->toDateString());
        $this->assertSame('90.00', $student->fee);
        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $group->id,
        ]);
    }

    public function test_reactivate_renegotiates_fee_group_and_dates(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $centroGroup = Group::factory()->for($centro)->create();
        $norteGroup = Group::factory()->for($norte)->create();
        $student = Student::factory()->forGroup($centroGroup)->retired()->create([
            'name' => 'Ana',
            'fee' => '90.00',
            'enrolled_at' => '2026-01-15',
        ]);

        $response = $this->from(route('students.index'))->patch(route('students.toggle', $student), [
            'action' => 'reactivate',
            'branch_id' => $norte->id,
            'group_id' => $norteGroup->id,
            'fee' => '150.50',
            'payment_day' => 9,
            'is_promo' => '1',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success', 'Bailarín reactivado');

        $student->refresh();
        $this->assertTrue($student->active);
        $this->assertNull($student->retired_at);
        $this->assertSame(now()->toDateString(), $student->enrolled_at->toDateString());
        $this->assertSame('150.50', $student->fee);
        $this->assertSame(9, $student->payment_day);
        $this->assertTrue($student->is_promo);

        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $norteGroup->id,
        ]);
        $this->assertSame(1, Registration::where('student_id', $student->id)->count());
    }

    public function test_reactivate_requires_the_new_fee_and_group(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->retired()->create(['name' => 'Ana']);

        $this->from(route('students.index'))->patch(route('students.toggle', $student), [
            'action' => 'reactivate',
        ])->assertRedirect(route('students.index'))
            ->assertSessionHasErrors(['branch_id', 'group_id', 'fee', 'payment_day']);

        $this->assertDatabaseHas('students', ['id' => $student->id, 'active' => false, 'fee' => '120.00']);
    }

    public function test_toggle_is_idempotent(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $retired = Student::factory()->forGroup($group)->create([
            'active' => false,
            'retired_at' => '2026-01-15',
        ]);

        $this->patch(route('students.toggle', $retired), ['action' => 'retire'])
            ->assertRedirect(route('students.index'));
        $this->assertSame('2026-01-15', $retired->fresh()->retired_at->toDateString());

        $active = Student::factory()->forGroup($group)->create([
            'enrolled_at' => '2026-01-15',
            'fee' => '120.00',
        ]);

        $this->patch(route('students.toggle', $active), [
            'action' => 'reactivate',
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'fee' => '200.00',
            'payment_day' => 3,
        ])->assertRedirect(route('students.index'));

        $active->refresh();
        $this->assertSame('2026-01-15', $active->enrolled_at->toDateString());
        $this->assertSame('120.00', $active->fee);
    }

    public function test_reactivate_form_shows_current_student_data(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->retired()->create([
            'name' => 'Ana Quispe',
            'fee' => '90.00',
        ]);

        $this->get(route('students.reactivate', $student))
            ->assertOk()
            ->assertSee('Reactivar bailarín')
            ->assertSee('Ana Quispe')
            ->assertSee('90.00');
    }

    public function test_action_must_be_retire_or_reactivate(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create();

        $this->from(route('students.index'))->patch(route('students.toggle', $student), [
            'action' => 'pause',
        ])->assertRedirect(route('students.index'))
            ->assertSessionHasErrors('action');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'active' => true]);
    }
}
