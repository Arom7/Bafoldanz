<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Movement;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\AttendanceTypeSeeder;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DemoStudentsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Humo del dominio: factories, esquema, relaciones, casts, scopes y seeders.
 */
class DomainSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_persist_the_full_domain_graph(): void
    {
        $this->seed(AttendanceTypeSeeder::class);

        $branch = Branch::factory()->centro()->create();
        $groupType = GroupType::factory()->create(['name' => 'Juvenil Intermedio']);
        $group = Group::factory()
            ->for($branch)
            ->for($groupType, 'groupType')
            ->schedule('17:00:00', '18:00:00')
            ->create();
        $student = Student::factory()->forGroup($group)->create();
        $director = User::factory()->create();

        $payment = Payment::factory()->for($student)->efectivo()->create([
            'received_by' => $director->id,
        ]);
        $ticket = Ticket::factory()->for($student)->create();
        $attendance = Attendance::factory()->for($ticket)->create();
        $movement = Movement::factory()->byDirector($director)->create([
            'created_by' => $director->id,
        ]);

        $this->assertDatabaseHas('students', ['id' => $student->id, 'active' => true]);
        $this->assertDatabaseHas('registrations', [
            'student_id' => $student->id,
            'group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'method' => 'Efectivo']);
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'student_id' => $student->id,
            'credits_balance' => Ticket::INITIAL_CREDITS,
        ]);
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'ticket_id' => $ticket->id,
        ]);
        $this->assertDatabaseHas('movements', ['id' => $movement->id, 'concept' => $movement->concept]);

        $this->assertTrue($student->registration->group->is($group));
        $this->assertTrue($student->group->is($group));
        $this->assertTrue($student->branch->is($branch));
        $this->assertTrue($group->groupType->is($groupType));
        $this->assertSame(1, $branch->groups()->count());
        $this->assertSame(1, $branch->registrations()->count());
        $this->assertTrue($payment->receivedBy->is($director));
        $this->assertTrue($movement->createdBy->is($director));
        $this->assertTrue($movement->director->is($director));
        $this->assertTrue($student->ticket->is($ticket));
        $this->assertTrue($ticket->attendances->contains($attendance));
        $this->assertTrue($attendance->ticket->is($ticket));
        $this->assertSame('P', $attendance->attendanceType->code);
    }

    public function test_student_has_only_one_registration(): void
    {
        $group = Group::factory()->create();
        $student = Student::factory()->forGroup($group)->create();

        $this->expectException(QueryException::class);

        Registration::create([
            'student_id' => $student->id,
            'group_id' => Group::factory()->create()->id,
        ]);
    }

    public function test_student_active_and_retired_scopes(): void
    {
        $active = Student::factory()->create();
        Student::factory()->retired()->create();

        $this->assertSame(1, Student::active()->count());
        $this->assertSame(1, Student::retired()->count());
        $this->assertTrue($active->is(Student::active()->first()));
    }

    public function test_payment_month_is_read_as_year_month(): void
    {
        $payment = Payment::factory()->create(['month' => '2026-03']);

        $this->assertSame('2026-03', $payment->month);
    }

    public function test_payments_and_movements_keep_a_void_reason(): void
    {
        $payment = Payment::factory()->voided('Mensualidad duplicada')->create();
        $movement = Movement::factory()->voided('Salida duplicada')->create();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'void_reason' => 'Mensualidad duplicada',
        ]);
        $this->assertDatabaseHas('movements', [
            'id' => $movement->id,
            'void_reason' => 'Salida duplicada',
        ]);
        $this->assertSame(0, Movement::notVoided()->count());
    }

    public function test_attendance_can_be_overwritten_per_ticket_and_day(): void
    {
        $this->seed(AttendanceTypeSeeder::class);

        $ticket = Ticket::factory()->create();
        $date = now()->toDateString();

        Attendance::create([
            'ticket_id' => $ticket->id,
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'P',
        ]);
        Attendance::updateOrCreate(
            [
                'ticket_id' => $ticket->id,
                'date' => $date,
                'record_kind' => 'session',
            ],
            ['attendance_type_code' => 'F'],
        );

        $this->assertDatabaseHas('attendances', [
            'ticket_id' => $ticket->id,
            'date' => $date,
            'record_kind' => 'session',
            'attendance_type_code' => 'F',
        ]);
        $this->assertSame(1, Attendance::count());
    }

    public function test_catalog_seeder_creates_branches_group_types_and_real_schedules(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('branches', 2);
        $this->assertDatabaseCount('group_types', 3);
        $this->assertDatabaseCount('groups', 6);

        $this->assertDatabaseHas('branches', ['name' => 'Centro', 'default_fee' => '120.00']);
        $this->assertDatabaseHas('branches', ['name' => 'Norte', 'default_fee' => '60.00']);

        $schedules = [
            'Infantil' => ['16:00:00', '17:00:00'],
            'Juvenil Intermedio' => ['17:00:00', '18:00:00'],
            'Juvenil Avanzado' => ['18:00:00', '19:00:00'],
        ];

        foreach (['Centro', 'Norte'] as $branchName) {
            $branch = Branch::where('name', $branchName)->firstOrFail();

            foreach ($schedules as $typeName => [$start, $end]) {
                $type = GroupType::where('name', $typeName)->firstOrFail();

                $this->assertDatabaseHas('groups', [
                    'branch_id' => $branch->id,
                    'group_type_id' => $type->id,
                    'hour_start' => $start,
                    'hour_end' => $end,
                    'is_active' => true,
                ]);
            }
        }

        // Idempotente: correrlo de nuevo no duplica catálogos.
        $this->seed(CatalogSeeder::class);
        $this->assertDatabaseCount('groups', 6);
    }

    public function test_demo_students_seeder_creates_students_with_registrations(): void
    {
        $this->seed([CatalogSeeder::class, DemoStudentsSeeder::class]);

        $this->assertDatabaseCount('students', 3);
        $this->assertDatabaseCount('registrations', 3);
        $this->assertDatabaseCount('tickets', 3);
        $this->assertDatabaseCount('groups', 6);

        $valeria = Student::where('name', 'Valeria')->firstOrFail();
        $this->assertSame('Juvenil Intermedio', $valeria->group->groupType->name);
        $this->assertSame('Centro', $valeria->branch->name);
        $this->assertSame('120.00', $valeria->fee);
        $this->assertSame(Ticket::INITIAL_CREDITS, $valeria->ticket->credits_balance);
    }
}
