<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * P3 — Anulación de un pago: endpoint, auditoría, efectos de dominio,
 * validación y doble anulación.
 */
class PaymentVoidTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00', 'America/La_Paz'));
        $this->seed(AttendanceTypeSeeder::class);

        $this->director = User::factory()->create(['name' => 'Directora Rosa']);
        config(['payments.received_by_id' => $this->director->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_void_records_audit_zeroes_ticket_cancels_pending_justification_and_retires_student(): void
    {
        $student = Student::factory()->create([
            'name' => 'Ana',
            'fee' => '120.00',
            'is_promo' => true,
            'enrolled_at' => '2026-01-15',
        ]);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 26]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'amount' => '120.00',
            'method' => 'Efectivo',
            'paid_at' => '2026-12-17',
            'received_by' => $this->director->id,
        ]);
        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-20',
        ]);

        $response = $this->from(route('payments.index', ['month' => '2026-12']))
            ->patch(route('payments.void', $payment), [
                'void_reason' => 'Cobro duplicado',
            ]);

        $response->assertRedirect(route('payments.index', ['month' => '2026-12']));
        $response->assertSessionHas('success', 'Pago anulado');

        $payment->refresh();
        $this->assertSame('2026-12-18 10:00:00', $payment->voided_at->format('Y-m-d H:i:s'));
        $this->assertSame($this->director->id, $payment->voided_by);
        $this->assertSame('Cobro duplicado', $payment->void_reason);

        $this->assertSame(0, $ticket->fresh()->credits_balance);
        $this->assertSame('cancelled', $justification->fresh()->makeup_status);
        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame(1, $ticket->attendances()->count());

        $student->refresh();
        $this->assertFalse($student->active);
        $this->assertFalse($student->is_promo);
        $this->assertSame('2026-12-18', $student->retired_at->toDateString());
        $this->assertSame('2026-01-15', $student->enrolled_at->toDateString());

        $this->assertFalse(Payment::query()->active()->whereKey($payment->id)->exists());
    }

    public function test_void_reason_is_optional_and_stored_as_null(): void
    {
        $student = Student::factory()->create(['enrolled_at' => '2026-01-15']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $this->patch(route('payments.void', $payment))
            ->assertRedirect(route('payments.index', ['month' => '2026-12']))
            ->assertSessionHasNoErrors();

        $this->assertNull($payment->fresh()->void_reason);
        $this->assertFalse($student->fresh()->active);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_void_rejects_a_reason_longer_than_255_characters_without_side_effects(): void
    {
        $student = Student::factory()->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $response = $this->from(route('payments.index', ['month' => '2026-12']))
            ->patch(route('payments.void', $payment), [
                'void_reason' => str_repeat('a', 256),
            ]);

        $response->assertRedirect(route('payments.index', ['month' => '2026-12']));
        $response->assertSessionHasErrors('void_reason');

        $this->assertNull($payment->fresh()->voided_at);
        $this->assertTrue($student->fresh()->active);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_an_already_voided_payment_cannot_be_voided_again(): void
    {
        $student = Student::factory()->create(['enrolled_at' => '2026-01-15']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $this->patch(route('payments.void', $payment), ['void_reason' => 'Original'])
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $student->refresh();
        $originalVoidedAt = $payment->voided_at->toDateTimeString();
        $originalRetiredAt = $student->retired_at->toDateString();

        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00', 'America/La_Paz'));

        $response = $this->from(route('payments.index', ['month' => '2026-12']))
            ->patch(route('payments.void', $payment), ['void_reason' => 'Otro motivo']);

        $response->assertRedirect(route('payments.index', ['month' => '2026-12']));
        $response->assertSessionHasErrors('payment');

        $payment->refresh();
        $this->assertSame($originalVoidedAt, $payment->voided_at->toDateTimeString());
        $this->assertSame('Original', $payment->void_reason);
        $this->assertSame($originalRetiredAt, $student->fresh()->retired_at->toDateString());
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_index_renders_void_action_for_recent_payments(): void
    {
        $student = Student::factory()->create(['name' => 'Ana']);
        $ticket = Ticket::factory()->for($student)->create();
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $this->get('/payments?month=2026-12')
            ->assertOk()
            ->assertSee('Anular')
            ->assertSee('data-void-payment-form', false)
            ->assertSee('action="'.route('payments.void', $payment).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="void_reason"', false);
    }

    public function test_a_new_payment_for_the_same_month_is_possible_after_voiding_and_reactivating(): void
    {
        $centro = Branch::factory()->centro()->create();
        $group = Group::factory()->for($centro)->create();
        $student = Student::factory()->forGroup($group)->create([
            'name' => 'Ana',
            'fee' => '120.00',
            'enrolled_at' => '2026-01-15',
        ]);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $this->patch(route('payments.void', $payment))->assertSessionHasNoErrors();

        $this->patch(route('students.toggle', $student), [
            'action' => 'reactivate',
            'group_id' => $group->id,
            'fee' => '120.00',
            'payment_day' => 5,
            'is_promo' => '0',
        ])->assertSessionHasNoErrors();

        $this->post('/payments', [
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ])->assertRedirect(route('payments.index', ['month' => '2026-12']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $ticket->payments()->count());
        $this->assertSame(1, $ticket->payments()->active()->count());
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }
}
