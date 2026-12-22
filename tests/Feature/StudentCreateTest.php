<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * F1-02 — Alta de alumno: formulario, creación transaccional (alumno +
 * inscripción + ticket + primer pago) y validación.
 */
class StudentCreateTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        $this->director = User::factory()->create();
        config(['payments.received_by_id' => $this->director->id]);
    }

    public function test_create_form_is_available(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->get('/students/create')
            ->assertOk()
            ->assertSee('Agregar bailarín')
            ->assertSee('Centro')
            ->assertSee('Juvenil Intermedio')
            ->assertSee('name="method"', false)
            ->assertSee('Efectivo')
            ->assertSee('Pago por QR');
    }

    public function test_store_creates_student_registration_and_ticket(): void
    {
        $this->seed(CatalogSeeder::class);

        $centro = Branch::where('name', 'Centro')->firstOrFail();
        $group = Group::where('branch_id', $centro->id)->firstOrFail();

        $response = $this->post('/students', [
            'name' => 'Valeria',
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
            'method' => 'Efectivo',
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

        $this->assertDatabaseHas('tickets', [
            'student_id' => $student->id,
            'credits_balance' => Ticket::INITIAL_CREDITS,
        ]);
        $this->assertSame(Ticket::INITIAL_CREDITS, $student->ticket->credits_balance);

        $this->assertDatabaseHas('payments', [
            'ticket_id' => $student->ticket->id,
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => '120.00',
            'method' => 'Efectivo',
            'paid_at' => now()->toDateString(),
            'received_by' => $this->director->id,
            'voided_at' => null,
        ]);
    }

    public function test_store_accepts_qr_as_payment_method(): void
    {
        $this->seed(CatalogSeeder::class);

        $group = Group::query()->where('is_active', true)->firstOrFail();

        $this->post('/students', [
            'name' => 'Valeria',
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
            'method' => 'Pago por QR',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'method' => 'Pago por QR',
            'amount' => '120.00',
        ]);
    }

    public function test_group_must_be_active(): void
    {
        $this->seed(CatalogSeeder::class);

        $group = Group::query()->where('is_active', true)->firstOrFail();
        $group->update(['is_active' => false]);

        $response = $this->from('/students/create')->post('/students', [
            'name' => 'Valeria',
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/students/create');
        $response->assertSessionHasErrors('group_id');
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_validation_rejects_missing_fields_and_invalid_payment_day(): void
    {
        $response = $this->from('/students/create')->post('/students', [
            'name' => '',
            'group_id' => '',
            'fee' => '',
            'payment_day' => 31,
            'method' => '',
        ]);

        $response->assertRedirect('/students/create');
        $response->assertSessionHasErrors(['name', 'group_id', 'fee', 'payment_day', 'method']);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_method_must_be_valid(): void
    {
        $this->seed(CatalogSeeder::class);

        $group = Group::query()->where('is_active', true)->firstOrFail();

        $this->from('/students/create')->post('/students', [
            'name' => 'Valeria',
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 10,
            'is_promo' => '0',
            'method' => 'Transferencia',
        ])->assertRedirect('/students/create')
            ->assertSessionHasErrors('method');

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_ticket_failure_rolls_back_student_and_registration(): void
    {
        $this->seed(CatalogSeeder::class);

        $group = Group::query()->where('is_active', true)->firstOrFail();

        Ticket::creating(function (): void {
            throw new RuntimeException('No se pudo crear el ticket');
        });

        try {
            $this->withoutExceptionHandling()->post('/students', [
                'name' => 'Valeria',
                'group_id' => $group->id,
                'fee' => '120.00',
                'payment_day' => 10,
                'is_promo' => '0',
                'method' => 'Efectivo',
            ]);

            $this->fail('Se esperaba la excepción del ticket.');
        } catch (RuntimeException $exception) {
            $this->assertSame('No se pudo crear el ticket', $exception->getMessage());
        }

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('registrations', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('payments', 0);
    }
}
