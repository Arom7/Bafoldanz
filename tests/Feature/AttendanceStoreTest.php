<?php

namespace Tests\Feature;

use App\Exceptions\AttendanceAlreadyMarkedException;
use App\Exceptions\InsufficientCreditsException;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Student;
use App\Models\Ticket;
use App\Services\AttendanceService;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2-01 — Registro de marcas básicas (`P`, `F`, `H`, `S`) con control
 * del saldo del ticket.
 */
class AttendanceStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_present_mark_decrements_the_ticket_balance(): void
    {
        $ticket = Ticket::factory()->create();
        $date = '2026-12-05';

        $response = $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => 'P',
        ]);

        $response->assertRedirect(route('attendance.index', ['date' => $date]));
        $response->assertSessionHas('success', 'Asistencia registrada');

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'P',
        ]);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_absence_and_holiday_also_consume_a_class(): void
    {
        $ticket = Ticket::factory()->create();

        $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'attendance_type_code' => 'F',
        ])->assertSessionHasNoErrors();

        $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-06',
            'attendance_type_code' => 'H',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('attendances', 2);
        $this->assertSame(11, $ticket->fresh()->credits_balance);
    }

    public function test_suspended_mark_does_not_consume_and_is_allowed_at_zero(): void
    {
        $ticket = Ticket::factory()->create(['credits_balance' => 0]);

        $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'attendance_type_code' => 'S',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'attendance_type_code' => 'S',
        ]);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_consuming_mark_is_rejected_when_the_balance_is_zero(): void
    {
        $ticket = Ticket::factory()->create(['credits_balance' => 0]);

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => '2026-12-05',
                'attendance_type_code' => 'P',
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
    }

    public function test_a_second_mark_for_the_same_day_is_rejected_without_double_discount(): void
    {
        $ticket = Ticket::factory()->create();
        $date = '2026-12-05';

        $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => 'P',
        ]);

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => $date,
                'attendance_type_code' => 'F',
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('attendances', 1);
        $this->assertSame(12, $ticket->fresh()->credits_balance);
    }

    public function test_unknown_ticket_and_invalid_date_are_rejected(): void
    {
        $ticket = Ticket::factory()->create();

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => 999999,
                'date' => '2026-13-99',
                'attendance_type_code' => 'P',
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors(['ticket_id', 'date']);

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_unknown_attendance_type_code_is_rejected_by_validation(): void
    {
        $ticket = Ticket::factory()->create();

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => '2026-12-05',
                'attendance_type_code' => 'X',
            ])
            ->assertSessionHasErrors('attendance_type_code');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_store_redirect_keeps_the_attendance_filters(): void
    {
        $branch = Branch::factory()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create();
        $ticket = Ticket::factory()->for($student)->create();
        $date = '2026-12-05';

        $response = $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => 'P',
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
            'date' => $date,
        ]));
        $response->assertSessionHasNoErrors();
    }

    public function test_store_rejects_unknown_filter_context(): void
    {
        $ticket = Ticket::factory()->create();

        $this->from('/attendance')
            ->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => '2026-12-05',
                'attendance_type_code' => 'P',
                'branch_id' => 999999,
            ])
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('branch_id');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    public function test_service_rejects_an_unknown_attendance_type_code(): void
    {
        $ticket = Ticket::factory()->create();

        // El FormRequest ya filtra códigos inválidos; este test fija la
        // defensa del servicio para que la refactorización no la pierda.
        $this->expectException(ModelNotFoundException::class);

        app(AttendanceService::class)->register([
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'attendance_type_code' => 'X',
        ]);
    }

    public function test_domain_exceptions_carry_their_validation_keys(): void
    {
        $ticket = Ticket::factory()->create();
        $date = '2026-12-05';

        $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'attendance_type_code' => 'P',
        ]);

        try {
            $this->withoutExceptionHandling()->post('/attendance', [
                'ticket_id' => $ticket->id,
                'date' => $date,
                'attendance_type_code' => 'F',
            ]);
            $this->fail('Se esperaba AttendanceAlreadyMarkedException.');
        } catch (AttendanceAlreadyMarkedException $exception) {
            $this->assertArrayHasKey('date', $exception->errors());
        }

        $emptyTicket = Ticket::factory()->create(['credits_balance' => 0]);

        try {
            $this->withoutExceptionHandling()->post('/attendance', [
                'ticket_id' => $emptyTicket->id,
                'date' => $date,
                'attendance_type_code' => 'P',
            ]);
            $this->fail('Se esperaba InsufficientCreditsException.');
        } catch (InsufficientCreditsException $exception) {
            $this->assertArrayHasKey('attendance_type_code', $exception->errors());
        }
    }
}
