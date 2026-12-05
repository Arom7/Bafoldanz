<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceType;
use App\Models\Student;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Sanidad del esquema y las relaciones de Tickets/Asistencias (F1-01):
 * ticket por alumno, marcas por ticket, tipos y reservas.
 */
class TicketSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_schema_uses_ticket_id_instead_of_student_id(): void
    {
        $this->assertTrue(Schema::hasColumns('tickets', [
            'id',
            'student_id',
            'credits_balance',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('attendances', [
            'id',
            'ticket_id',
            'date',
            'record_kind',
            'attendance_type_code',
            'expired_at',
            'makeup_status',
            'makeup_attendance_id',
            'created_at',
            'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('attendances', 'student_id'));
        $this->assertFalse(Schema::hasColumn('attendances', 'code'));

        $this->assertTrue(Schema::hasColumns('attendance_types', [
            'code',
            'name',
            'credit_delta',
        ]));
    }

    public function test_student_has_exactly_one_ticket(): void
    {
        $student = Student::factory()->create();
        $ticket = Ticket::factory()->for($student)->create();

        $this->assertTrue($student->ticket->is($ticket));
        $this->assertTrue($ticket->student->is($student));
        $this->assertSame(Ticket::INITIAL_CREDITS, $ticket->credits_balance);

        $this->expectException(QueryException::class);
        Ticket::factory()->create(['student_id' => $student->id]);
    }

    public function test_attendance_is_unique_per_ticket_day_and_record_kind(): void
    {
        $ticket = Ticket::factory()->create();
        $date = now()->toDateString();

        Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'P',
        ]);

        $this->expectException(QueryException::class);

        Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'F',
        ]);
    }

    public function test_followup_can_share_the_day_with_a_session_record(): void
    {
        $ticket = Ticket::factory()->create();
        $date = now()->toDateString();

        Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'session',
        ]);
        Attendance::factory()->for($ticket)->create([
            'date' => $date,
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
        ]);

        $this->assertSame(2, Attendance::count());
    }

    public function test_each_justification_has_at_most_one_makeup_result(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = Attendance::factory()->for($ticket)->create([
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => now()->addDays(15)->toDateString(),
        ]);

        Attendance::factory()->for($ticket)->create([
            'date' => now()->addDay()->toDateString(),
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->expectException(QueryException::class);

        Attendance::factory()->for($ticket)->create([
            'date' => now()->addDays(2)->toDateString(),
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);
    }

    public function test_ticket_attendance_type_and_makeup_relations(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = Attendance::factory()->for($ticket)->create([
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => now()->addDays(15)->toDateString(),
        ]);
        $makeup = Attendance::factory()->for($ticket)->create([
            'date' => now()->addDay()->toDateString(),
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->assertTrue($ticket->attendances->contains($justification));
        $this->assertSame('J', $justification->attendanceType->code);
        $this->assertTrue($justification->makeupResult->is($makeup));
        $this->assertTrue($makeup->resolvedMakeup->is($justification));
        $this->assertSame('R', $makeup->attendanceType->code);
    }

    public function test_attendance_type_seeder_loads_the_six_codes_idempotently(): void
    {
        $this->assertDatabaseCount('attendance_types', 6);

        $this->assertSame('Presente', AttendanceType::findOrFail('P')->name);
        $this->assertSame(-1, AttendanceType::findOrFail('P')->credit_delta);
        $this->assertSame(-1, AttendanceType::findOrFail('F')->credit_delta);
        $this->assertSame(0, AttendanceType::findOrFail('J')->credit_delta);
        $this->assertSame(-1, AttendanceType::findOrFail('R')->credit_delta);
        $this->assertSame(-1, AttendanceType::findOrFail('H')->credit_delta);
        $this->assertSame(0, AttendanceType::findOrFail('S')->credit_delta);

        $this->seed(AttendanceTypeSeeder::class);
        $this->assertDatabaseCount('attendance_types', 6);
    }
}
