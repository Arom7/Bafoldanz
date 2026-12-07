<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F2-03 — Reposición (`R`): resuelve una `J` pendiente, consume la clase
 * reservada y respeta la ventana hasta las 21:00 de `expired_at`.
 */
class AttendanceMakeupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);

        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00', 'America/La_Paz'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_makeup_resolves_the_pending_justification(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket);

        $response = $this->mark($ticket, '2026-12-10', 'R', $justification->id);

        $response->assertRedirect(route('attendance.index', ['date' => '2026-12-10']));
        $response->assertSessionHas('success', 'Asistencia registrada');

        $makeup = Attendance::query()
            ->where('ticket_id', $ticket->id)
            ->where('attendance_type_code', 'R')
            ->firstOrFail();

        $this->assertSame('session', $makeup->record_kind);
        $this->assertSame($justification->id, $makeup->makeup_attendance_id);
        $this->assertSame('completed', $justification->fresh()->makeup_status);
        $this->assertTrue($justification->fresh()->makeupResult->is($makeup));
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_makeup_rejects_a_justification_from_another_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket);

        $otherTicket = Ticket::factory()->create();

        $this->mark($otherTicket, '2026-12-10', 'R', $justification->id)
            ->assertSessionHasErrors('makeup_attendance_id');

        $this->assertSame('pending', $justification->fresh()->makeup_status);
        $this->assertSame(0, Attendance::query()->where('attendance_type_code', 'R')->count());
    }

    public function test_makeup_rejects_a_justification_that_is_not_pending(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket);
        $justification->update(['makeup_status' => 'completed']);

        $this->mark($ticket, '2026-12-10', 'R', $justification->id)
            ->assertSessionHasErrors('makeup_attendance_id');

        $this->assertSame(0, Attendance::query()->where('attendance_type_code', 'R')->count());
    }

    public function test_makeup_rejects_a_date_after_expiration(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->mark($ticket, '2026-12-21', 'R', $justification->id)
            ->assertSessionHasErrors('date');

        $this->assertSame('pending', $justification->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_makeup_is_allowed_before_2100_on_the_expiration_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 20:59:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->mark($ticket, '2026-12-20', 'R', $justification->id)
            ->assertSessionHasNoErrors();

        $this->assertSame('completed', $justification->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_makeup_is_rejected_at_2100_on_the_expiration_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->mark($ticket, '2026-12-20', 'R', $justification->id)
            ->assertSessionHasErrors('date');

        $this->assertSame('pending', $justification->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_makeup_requires_a_class_in_the_balance(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = $this->pendingJustification($ticket);
        $ticket->update(['credits_balance' => 0]);

        $this->mark($ticket, '2026-12-10', 'R', $justification->id)
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertSame('pending', $justification->fresh()->makeup_status);
    }

    public function test_makeup_requires_the_justification_reference(): void
    {
        $ticket = Ticket::factory()->create();
        $this->pendingJustification($ticket);

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => '2026-12-10',
                'attendance_type_code' => 'R',
            ])
            ->assertSessionHasErrors('makeup_attendance_id');
    }

    private function pendingJustification(Ticket $ticket, string $expiredAt = '2026-12-20'): Attendance
    {
        return Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => $expiredAt,
        ]);
    }

    private function mark(Ticket $ticket, string $date, string $code, ?int $justificationId = null): TestResponse
    {
        return $this->from('/attendance')->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => $code,
            'makeup_attendance_id' => $justificationId,
        ]);
    }
}
