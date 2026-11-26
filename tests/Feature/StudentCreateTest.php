<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\Student;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2a.2 — Alta de alumno: formulario, creación transaccional y validación.
 */
class StudentCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_is_available(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/students/create')
            ->assertOk()
            ->assertSee('Agregar bailarín')
            ->assertSee('Centro')
            ->assertSee('Juvenil Intermedio');
    }

    public function test_store_creates_student_and_registration(): void
    {
        $this->seed(CatalogSeeder::class);

        $centro = Branch::where('name', 'Centro')->firstOrFail();
        $group = Group::where('branch_id', $centro->id)->firstOrFail();

        $response = $this->post('/students', [
            'name' => 'Valeria',
            'branch_id' => $centro->id,
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
        ]);

        $response->assertRedirect(route('students.index'));
        $response->assertSessionHas('success', 'Bailarín agregado');

        $student = Student::where('name', 'Valeria')->firstOrFail();

        $this->assertTrue($student->active);
        $this->assertFalse($student->is_promo);
        $this->assertSame('120.00', $student->fee);
        $this->assertSame(10, $student->payment_day);
        $this->assertSame(now()->toDateString(), $student->enrolled_at->toDateString());
        $this->assertNull($student->retired_at);

        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $group->id,
        ]);
    }

    public function test_group_must_belong_to_the_selected_branch(): void
    {
        $this->seed(CatalogSeeder::class);

        $centro = Branch::where('name', 'Centro')->firstOrFail();
        $norte = Branch::where('name', 'Norte')->firstOrFail();
        $norteGroup = Group::where('branch_id', $norte->id)->firstOrFail();

        $response = $this->from('/students/create')->post('/students', [
            'name' => 'Valeria',
            'branch_id' => $centro->id,
            'group_id' => $norteGroup->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
        ]);

        $response->assertRedirect('/students/create');
        $response->assertSessionHasErrors('group_id');
        $this->assertDatabaseCount('students', 0);
    }

    public function test_validation_rejects_missing_fields_and_invalid_payment_day(): void
    {
        $response = $this->from('/students/create')->post('/students', [
            'name' => '',
            'branch_id' => '',
            'group_id' => '',
            'fee' => '',
            'payment_day' => 31,
        ]);

        $response->assertRedirect('/students/create');
        $response->assertSessionHasErrors(['name', 'branch_id', 'group_id', 'fee', 'payment_day']);
        $this->assertDatabaseCount('students', 0);
    }
}
