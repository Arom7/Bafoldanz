<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F2-04 — Corrección de una marca: actualiza el tipo vigente y recalcula
 * el saldo en la misma transacción, sin historial append-only.
 */
class AttendanceCorrectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_correcting_a_consuming_mark_to_a_free_mark_refunds_the_class(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $response = $this->correct($mark, 'S');

        $response->assertRedirect(route('attendance.index', ['date' => '2026-12-05']));
        $response->assertSessionHas('success', 'Asistencia corregida');
        $response->assertSessionHasNoErrors();

        $this->assertSame('S', $mark->fresh()->attendance_type_code);
        $this->assertNull($mark->fresh()->expired_at);
        $this->assertNull($mark->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_free_mark_to_a_consuming_mark_charges_a_class(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'S', '2026-12-05');

        $this->correct($mark, 'P')->assertSessionHasNoErrors();

        $this->assertSame('P', $mark->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_between_consuming_marks_keeps_the_balance(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $this->correct($mark, 'F')->assertSessionHasNoErrors();

        $this->assertSame('F', $mark->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_to_the_same_type_is_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $this->correct($mark, 'P')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('P', $mark->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_followup_mark_is_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $followup = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
        ]);

        $this->correct($followup, 'S')->assertSessionHasErrors('attendance');

        $this->assertSame('F', $followup->fresh()->attendance_type_code);
    }

    public function test_correcting_a_makeup_mark_is_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->mark($ticket, 'J', '2026-12-01');
        $justification->update(['makeup_status' => 'completed']);

        $makeup = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);
        $ticket->decrement('credits_balance');

        $this->correct($makeup, 'S')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('R', $makeup->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_pending_justification_closes_the_reserve(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->mark($ticket, 'J', '2026-12-05');

        $this->correct($justification, 'F')->assertSessionHasNoErrors();

        $this->assertSame('F', $justification->fresh()->attendance_type_code);
        $this->assertNull($justification->fresh()->expired_at);
        $this->assertNull($justification->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_resolved_justification_is_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->mark($ticket, 'J', '2026-12-05');
        $justification->update(['makeup_status' => 'completed']);

        $this->correct($justification, 'F')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('J', $justification->fresh()->attendance_type_code);
        $this->assertSame('completed', $justification->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_an_absence_to_a_justification_reserves_a_class(): void
    {
        $ticket = Ticket::factory()->create();
        $this->withPayment($ticket, '2026-12-01');
        $absence = $this->mark($ticket, 'F', '2026-12-05');

        $this->correct($absence, 'J')->assertSessionHasNoErrors();

        $this->assertSame('J', $absence->fresh()->attendance_type_code);
        $this->assertSame('pending', $absence->fresh()->makeup_status);
        $this->assertSame('2026-12-20', $absence->fresh()->expired_at->toDateString());
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_pending_justification_takes_precedence_over_a_missing_payment_when_correcting(): void
    {
        $ticket = Ticket::factory()->create();
        $this->pendingJustification($ticket, '2026-12-04');
        $absence = $this->mark($ticket, 'F', '2026-12-05');

        // Sin pago vigente, pero con una J pendiente: el error cae sobre el
        // tipo (regla de "una pendiente") y no sobre la fecha (falta de pago).
        $this->correct($absence, 'J')
            ->assertSessionHasErrors('attendance_type_code')
            ->assertSessionDoesntHaveErrors('date');

        $this->assertSame('F', $absence->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_justification_with_a_makeup_result_is_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->mark($ticket, 'J', '2026-12-01');

        // La `J` sigue con `makeup_status = pending`, pero ya tiene una `R`
        // que la resuelve: no se puede reescribir.
        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->correct($justification, 'F')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('J', $justification->fresh()->attendance_type_code);
        $this->assertSame('pending', $justification->fresh()->makeup_status);
    }

    public function test_correcting_to_a_justification_requires_an_eligible_payment(): void
    {
        $ticket = Ticket::factory()->create();
        $absence = $this->mark($ticket, 'F', '2026-12-05');

        $this->correct($absence, 'J')->assertSessionHasErrors('date');

        $this->assertSame('F', $absence->fresh()->attendance_type_code);
        $this->assertNull($absence->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_to_a_justification_rejects_another_pending_justification(): void
    {
        $ticket = Ticket::factory()->create();
        $this->withPayment($ticket, '2026-12-01');
        $this->mark($ticket, 'J', '2026-12-04');
        $absence = $this->mark($ticket, 'F', '2026-12-05');

        $this->correct($absence, 'J')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('F', $absence->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_to_a_justification_rejects_another_in_the_payment_cycle(): void
    {
        $ticket = Ticket::factory()->create();
        $this->withPayment($ticket, '2026-12-01');

        $previous = $this->mark($ticket, 'J', '2026-12-03');
        $previous->update(['makeup_status' => 'completed']);

        $absence = $this->mark($ticket, 'F', '2026-12-05');

        $this->correct($absence, 'J')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('F', $absence->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_to_a_justification_without_a_class_to_reserve_is_rejected(): void
    {
        $ticket = Ticket::factory()->create(['credits_balance' => 0]);
        $this->withPayment($ticket, '2026-12-01');
        $suspended = $this->mark($ticket, 'S', '2026-12-05');

        $this->correct($suspended, 'J')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('S', $suspended->fresh()->attendance_type_code);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_correcting_a_free_mark_to_a_consuming_mark_requires_a_class(): void
    {
        $ticket = Ticket::factory()->create(['credits_balance' => 0]);
        $suspended = $this->mark($ticket, 'S', '2026-12-05');

        $this->correct($suspended, 'P')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('S', $suspended->fresh()->attendance_type_code);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_correction_rejects_the_reposition_type_and_unknown_codes(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $this->correct($mark, 'R')->assertSessionHasErrors('attendance_type_code');
        $this->correct($mark, 'X')->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('P', $mark->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_correct_redirect_keeps_the_attendance_filters(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $branch = Branch::factory()->create();
        $group = Group::factory()->for($branch)->create();

        $response = $this->from('/attendance')
            ->patch("/attendance/{$mark->id}/correct", [
                'attendance_type_code' => 'S',
                'branch_id' => $branch->id,
                'group_id' => $group->id,
                'search' => 'Ana',
                'page' => 2,
            ]);

        $response->assertRedirect(route('attendance.index', [
            'search' => 'Ana',
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'page' => 2,
            'date' => '2026-12-05',
        ]));
        $response->assertSessionHasNoErrors();
    }

    public function test_correct_rejects_unknown_filter_context(): void
    {
        $ticket = Ticket::factory()->create();
        $mark = $this->mark($ticket, 'P', '2026-12-05');

        $this->from('/attendance')
            ->patch("/attendance/{$mark->id}/correct", [
                'attendance_type_code' => 'S',
                'group_id' => 999999,
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('group_id');

        $this->assertSame('P', $mark->fresh()->attendance_type_code);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_unknown_attendance_returns_not_found(): void
    {
        $this->from('/attendance')
            ->patch('/attendance/999999/correct', ['attendance_type_code' => 'S'])
            ->assertNotFound();
    }

    private function mark(Ticket $ticket, string $code, string $date): Attendance
    {
        $cost = in_array($code, ['P', 'F', 'H'], true) ? 1 : 0;

        if ($cost > 0) {
            $ticket->decrement('credits_balance', $cost);
        }

        return Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => $code,
            'expired_at' => $code === 'J' ? '2026-12-20' : null,
            'makeup_status' => $code === 'J' ? 'pending' : null,
        ]);
    }

    private function pendingJustification(Ticket $ticket, string $date): Attendance
    {
        return Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'expired_at' => '2026-12-20',
            'makeup_status' => 'pending',
        ]);
    }

    private function withPayment(Ticket $ticket, string $paidAt): void
    {
        Payment::factory()->for($ticket->student)->create([
            'month' => '2026-12-01',
            'paid_at' => $paidAt,
        ]);
    }

    private function correct(Attendance $mark, string $code): TestResponse
    {
        return $this->from('/attendance')
            ->patch("/attendance/{$mark->id}/correct", [
                'attendance_type_code' => $code,
            ]);
    }
}
