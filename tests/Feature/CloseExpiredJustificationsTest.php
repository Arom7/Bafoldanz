<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * F2-07 — Cierre de faltas justificadas vencidas a las 21:00 de La Paz:
 * genera la `F` de seguimiento, consume la reserva y es idempotente.
 */
class CloseExpiredJustificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_command_closes_a_justification_at_2100_and_creates_the_followup(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 13]);
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->artisan('attendance:close-expired')
            ->expectsOutputToContain('Se cerró 1 falta justificada vencida.')
            ->assertSuccessful();

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-20',
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->assertSame('expired', $justification->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_command_does_not_close_before_2100(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 20:59:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 13]);
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->artisan('attendance:close-expired')
            ->expectsOutputToContain('Se cerraron 0 faltas justificadas vencidas.')
            ->assertSuccessful();

        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame('pending', $justification->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_command_ignores_justifications_that_expire_later(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 13]);
        $justification = $this->pendingJustification($ticket, '2026-12-21');

        $this->artisan('attendance:close-expired')->assertSuccessful();

        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame('pending', $justification->fresh()->makeup_status);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_command_closes_overdue_justifications_after_a_missed_run(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 08:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 13]);
        $justification = $this->pendingJustification($ticket, '2026-12-20');

        $this->artisan('attendance:close-expired')->assertSuccessful();

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-20',
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->assertSame('expired', $justification->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_command_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 13]);
        $this->pendingJustification($ticket, '2026-12-20');

        $this->artisan('attendance:close-expired')->assertSuccessful();
        $this->artisan('attendance:close-expired')->assertSuccessful();

        $this->assertSame(1, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_command_ignores_justifications_already_resolved_by_a_makeup(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $ticket = Ticket::factory()->create(['credits_balance' => 12]);
        $justification = $this->pendingJustification($ticket, '2026-12-20');
        $justification->update(['makeup_status' => 'completed']);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-18',
            'record_kind' => 'session',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->artisan('attendance:close-expired')->assertSuccessful();

        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame('completed', $justification->fresh()->makeup_status);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_daily_command_is_scheduled_at_2100_la_paz(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'attendance:close-expired'));

        $this->assertNotNull($event);
        $this->assertSame('0 21 * * *', $event->expression);
        $this->assertSame('America/La_Paz', $event->timezone);
    }

    private function pendingJustification(Ticket $ticket, string $expiredAt): Attendance
    {
        return Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => $expiredAt,
        ]);
    }
}
