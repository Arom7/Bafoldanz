<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F2-02 — Falta justificada (`J`): reserva una clase, vence a los 15 días
 * y se limita a una por pago vigente y una pendiente por ticket.
 */
class AttendanceJustificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_justification_is_created_pending_and_reserves_a_class(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');

        $response = $this->mark($ticket, '2026-12-05', 'J');

        $response->assertRedirect(route('attendance.index', ['date' => '2026-12-05']));
        $response->assertSessionHas('success', 'Asistencia registrada');

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-20',
        ]);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_justification_requires_an_eligible_payment(): void
    {
        $ticket = Ticket::factory()->create();

        $this->mark($ticket, '2026-12-05', 'J')
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_justification_rejects_a_payment_made_after_the_absence(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-10');

        $this->mark($ticket, '2026-12-05', 'J')
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_justification_rejects_a_voided_payment(): void
    {
        $ticket = Ticket::factory()->create();

        Payment::factory()->for($ticket->student)->voided()->create([
            'month' => '2026-12-01',
            'paid_at' => '2026-12-01',
        ]);

        $this->mark($ticket, '2026-12-05', 'J')
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_justification_requires_a_class_to_reserve(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');
        $ticket->update(['credits_balance' => 0]);

        $this->mark($ticket, '2026-12-05', 'J')
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_only_one_pending_justification_is_allowed(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');

        $this->mark($ticket, '2026-12-05', 'J')->assertSessionHasNoErrors();

        $this->mark($ticket, '2026-12-06', 'J')
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertSame(1, Attendance::count());
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_pending_justification_takes_precedence_over_a_missing_payment(): void
    {
        $ticket = Ticket::factory()->create();
        $this->pendingJustification($ticket, '2026-12-05');

        // Sin pago vigente, pero con una J pendiente: primero se evalúa la
        // regla de "una pendiente" y el error cae sobre el tipo, no la fecha.
        $this->mark($ticket, '2026-12-06', 'J')
            ->assertSessionHasErrors('attendance_type_code')
            ->assertSessionDoesntHaveErrors('date');

        $this->assertSame(1, Attendance::count());
    }

    public function test_one_justification_per_payment_cycle(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');

        $this->mark($ticket, '2026-12-05', 'J')->assertSessionHasNoErrors();

        // Simula una J ya resuelta por una reposición.
        Attendance::query()->update(['makeup_status' => 'completed']);

        $this->mark($ticket, '2026-12-06', 'J')
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertSame(1, Attendance::count());
    }

    public function test_a_new_payment_allows_a_new_justification(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');

        $this->mark($ticket, '2026-12-05', 'J')->assertSessionHasNoErrors();

        Attendance::query()->update(['makeup_status' => 'completed']);

        Payment::factory()->for($ticket->student)->create([
            'month' => '2027-01-01',
            'paid_at' => '2026-12-06',
        ]);

        $this->mark($ticket, '2026-12-07', 'J')->assertSessionHasNoErrors();

        $this->assertSame(2, Attendance::count());
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_pending_justification_reduces_the_free_classes_for_consuming_marks(): void
    {
        $ticket = $this->ticketWithPayment('2026-12-01');
        $ticket->update(['credits_balance' => 2]);

        $this->mark($ticket, '2026-12-05', 'J')->assertSessionHasNoErrors();

        // 2 clases, 1 reservada: queda 1 libre para P.
        $this->mark($ticket, '2026-12-06', 'P')->assertSessionHasNoErrors();

        // Con 1 clase en saldo y 1 reservada, F ya no tiene clase libre.
        $this->mark($ticket, '2026-12-07', 'F')
            ->assertSessionHasErrors('attendance_type_code');

        // S no consume ni reserva: se permite.
        $this->mark($ticket, '2026-12-07', 'S')->assertSessionHasNoErrors();

        $this->assertSame(3, Attendance::count());
        $this->assertSame(1, $ticket->fresh()->credits_balance);
    }

    private function pendingJustification(Ticket $ticket, string $date): Attendance
    {
        return Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => Carbon::parse($date)->addDays(15)->toDateString(),
        ]);
    }

    private function ticketWithPayment(string $paidAt): Ticket
    {
        $ticket = Ticket::factory()->create();

        Payment::factory()->for($ticket->student)->create([
            'month' => '2026-12-01',
            'paid_at' => $paidAt,
        ]);

        return $ticket;
    }

    private function mark(Ticket $ticket, string $date, string $code): TestResponse
    {
        return $this->from('/attendance')->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => $code,
        ]);
    }
}
