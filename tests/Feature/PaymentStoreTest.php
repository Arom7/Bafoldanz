<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use RuntimeException;
use Tests\TestCase;

/**
 * P1 — Registro de una mensualidad: formulario, endpoint, renovación de 13
 * clases y validaciones de negocio.
 */
class PaymentStoreTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00', 'America/La_Paz'));

        $this->director = User::factory()->create();
        config(['payments.received_by_id' => $this->director->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_create_form_lists_active_students_with_ticket_and_preselects_the_student(): void
    {
        $ticket = $this->ticketFor(['name' => 'Valeria']);
        $retired = Student::factory()->retired()->create(['name' => 'Bailarina Retirada']);
        Ticket::factory()->for($retired)->create();

        $this->get('/payments/create?student_id='.$ticket->student_id)
            ->assertOk()
            ->assertSee('Registrar pago')
            ->assertSee('Valeria')
            ->assertSee('Pago por QR')
            ->assertSee('Mes que se cobra')
            ->assertSee('Mes actual o anteriores, dentro de la ventana de cobro.')
            ->assertSeeHtml('name="month"')
            ->assertSeeHtml('value="2026-12" selected')
            ->assertSeeHtml('required')
            ->assertDontSee('type="month"', false)
            ->assertDontSee('Bailarina Retirada')
            ->assertSee('href="'.route('payments.index').'"', false)
            ->assertViewHas('selectedStudentId', (string) $ticket->student_id);
    }

    public function test_store_creates_the_payment_and_adds_renewal_credits_to_the_ticket(): void
    {
        $ticket = $this->ticketFor(['fee' => '120.00'], ['credits_balance' => 5]);

        $response = $this->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect(route('payments.index', ['month' => '2026-12']));
        $response->assertSessionHas('success', 'Pago registrado');

        $this->assertDatabaseHas('payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12-01',
            'amount' => '120.00',
            'method' => 'Efectivo',
            'paid_at' => '2026-12-18',
            'received_by' => $this->director->id,
            'voided_at' => null,
        ]);
        $this->assertSame(18, $ticket->fresh()->credits_balance);
    }

    public function test_previous_month_within_the_collection_window_is_accepted(): void
    {
        $ticket = $this->ticketFor(['enrolled_at' => '2026-10-15']);

        $this->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-11',
            'method' => 'Pago por QR',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-11-01',
            'method' => 'Pago por QR',
        ]);
        $this->assertSame(26, $ticket->fresh()->credits_balance);
    }

    public function test_same_month_of_different_years_are_distinct_payments(): void
    {
        $ticket = $this->ticketFor(['enrolled_at' => '2025-01-10']);
        Payment::factory()->for($ticket)->create(['month' => '2026-12']);

        $this->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2025-12',
            'method' => 'Efectivo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $ticket->payments()->count());
        $this->assertSame(26, $ticket->fresh()->credits_balance);
    }

    public function test_second_active_payment_for_the_same_month_is_rejected(): void
    {
        $ticket = $this->ticketFor([], ['credits_balance' => 10]);
        Payment::factory()->for($ticket)->create(['month' => '2026-12']);

        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors('month');
        $this->assertSame(1, $ticket->payments()->count());
        $this->assertSame(10, $ticket->fresh()->credits_balance);
    }

    public function test_an_annulled_payment_does_not_block_a_new_payment_for_the_same_month(): void
    {
        $ticket = $this->ticketFor([], ['credits_balance' => 5]);
        Payment::factory()->for($ticket)->voided()->create(['month' => '2026-12']);

        $this->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $ticket->payments()->count());
        $this->assertSame(1, $ticket->payments()->active()->count());
        $this->assertSame(18, $ticket->fresh()->credits_balance);
    }

    public function test_future_month_is_rejected(): void
    {
        $ticket = $this->ticketFor([], ['credits_balance' => 13]);

        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2027-01',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors('month');
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_month_before_the_collection_window_is_rejected(): void
    {
        $ticket = $this->ticketFor(['enrolled_at' => '2026-12-10']);

        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-11',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors('month');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_retired_student_cannot_receive_a_payment(): void
    {
        $ticket = $this->ticketFor(['active' => false, 'retired_at' => '2026-12-01']);

        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors('ticket_id');
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_validation_rejects_missing_fields_and_invalid_values(): void
    {
        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => '',
            'month' => '2026-13',
            'method' => 'Transferencia',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors(['ticket_id', 'month', 'method']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_ticket_must_exist(): void
    {
        $response = $this->from('/payments/create')->post('/payments', [
            'ticket_id' => 999999,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ]);

        $response->assertRedirect('/payments/create');
        $response->assertSessionHasErrors('ticket_id');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_and_credit_renewal_are_atomic(): void
    {
        $ticket = $this->ticketFor([], ['credits_balance' => 13]);

        Payment::created(function (): void {
            throw new RuntimeException('Fallo simulado');
        });

        try {
            $this->withoutExceptionHandling()->post('/payments', [
                'ticket_id' => $ticket->id,
                'month' => '2026-12',
                'method' => 'Efectivo',
            ]);
            $this->fail('Se esperaba el fallo simulado.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Fallo simulado', $exception->getMessage());
        }

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    /**
     * @param  array<string, mixed>  $studentAttributes
     * @param  array<string, mixed>  $ticketAttributes
     */
    private function ticketFor(array $studentAttributes = [], array $ticketAttributes = []): Ticket
    {
        $student = Student::factory()->create($studentAttributes);

        return Ticket::factory()->for($student)->create($ticketAttributes);
    }
}
