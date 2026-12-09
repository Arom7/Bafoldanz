<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * F2-08 — Baja automática a las 21:00 de La Paz cuando el alumno pasa
 * 15 días calendario sin una marca de clase ni una renovación.
 */
class RetireInactiveStudentsTest extends TestCase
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

    public function test_command_retires_a_student_after_15_days_without_activity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create([
            'enrolled_at' => '2026-11-01',
            'is_promo' => true,
            'fee' => '90.00',
        ]);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 8]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'P',
        ]);

        $this->artisan('students:retire-inactive')
            ->expectsOutputToContain('Se dio de baja 1 alumno por inactividad.')
            ->assertSuccessful();

        $student->refresh();
        $this->assertFalse($student->active);
        $this->assertFalse($student->is_promo);
        $this->assertSame('2026-12-20', $student->retired_at->toDateString());
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_command_waits_until_2100_on_the_deadline_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 20:59:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 8]);

        Attendance::factory()->for($ticket)->create(['date' => '2026-12-05']);

        $this->artisan('students:retire-inactive')
            ->expectsOutputToContain('Se dieron de baja 0 alumnos por inactividad.')
            ->assertSuccessful();

        $this->assertTrue($student->fresh()->active);
        $this->assertSame(8, $ticket->fresh()->credits_balance);
    }

    public function test_command_keeps_students_within_the_15_day_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-12-06']);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertTrue($student->fresh()->active);
        $this->assertNull($student->fresh()->retired_at);
    }

    public function test_command_uses_the_last_valid_payment_as_activity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-11-20']);

        Payment::factory()->for($student)->create([
            'month' => '2026-12',
            'paid_at' => '2026-12-10',
        ]);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertTrue($student->fresh()->active);
    }

    public function test_enrolled_at_after_a_reactivation_restarts_the_inactivity_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-12-18']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-11-20']);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertTrue($student->fresh()->active);
        $this->assertNull($student->fresh()->retired_at);
    }

    public function test_command_ignores_voided_payments_when_measuring_inactivity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-11-20']);

        Payment::factory()->for($student)->voided()->create([
            'month' => '2026-12',
            'paid_at' => '2026-12-18',
        ]);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertFalse($student->fresh()->active);
    }

    public function test_command_uses_enrolled_at_when_there_is_no_activity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-12-05']);
        Ticket::factory()->for($student)->create();

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertFalse($student->fresh()->active);
        $this->assertSame('2026-12-20', $student->fresh()->retired_at->toDateString());
    }

    public function test_followup_marks_do_not_reset_inactivity(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-11-20']);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-19',
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
        ]);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertFalse($student->fresh()->active);
    }

    public function test_command_cancels_a_pending_justification_without_a_followup(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 5]);

        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-11-20',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-05',
        ]);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertSame('cancelled', $justification->fresh()->makeup_status);
        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_command_retires_overdue_students_after_a_missed_run(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 08:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-12-05']);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertFalse($student->fresh()->active);
        $this->assertSame('2026-12-23', $student->fresh()->retired_at->toDateString());
    }

    public function test_command_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);
        $ticket = Ticket::factory()->for($student)->create();

        Attendance::factory()->for($ticket)->create(['date' => '2026-12-05']);

        $this->artisan('students:retire-inactive')->assertSuccessful();
        $firstRun = $student->fresh();

        $this->artisan('students:retire-inactive')
            ->expectsOutputToContain('Se dieron de baja 0 alumnos por inactividad.')
            ->assertSuccessful();

        $this->assertSame(
            $firstRun->retired_at->toDateString(),
            $student->fresh()->retired_at->toDateString(),
        );
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_command_ignores_active_students_without_a_ticket(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 21:00:00', 'America/La_Paz'));

        $student = Student::factory()->create(['enrolled_at' => '2026-11-01']);

        $this->artisan('students:retire-inactive')->assertSuccessful();

        $this->assertTrue($student->fresh()->active);
    }

    public function test_inactive_command_runs_after_closing_justifications_at_2100_la_paz(): void
    {
        $events = collect(app(Schedule::class)->events());

        $closeIndex = $events->search(
            fn ($event) => str_contains((string) $event->command, 'attendance:close-expired'),
        );
        $retireIndex = $events->search(
            fn ($event) => str_contains((string) $event->command, 'students:retire-inactive'),
        );

        $this->assertNotFalse($closeIndex);
        $this->assertNotFalse($retireIndex);
        $this->assertLessThan($retireIndex, $closeIndex);

        $event = $events[$retireIndex];
        $this->assertSame('0 21 * * *', $event->expression);
        $this->assertSame('America/La_Paz', $event->timezone);
    }
}
