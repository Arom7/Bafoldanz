<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Student;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1-03 — Ruta base de asistencia: responde y valida sus filtros mínimos.
 * F2-05 — Pase de lista: filtro por grupo, saldo y estado por ticket.
 */
class AttendanceIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_attendance_base_route_is_available(): void
    {
        $this->get('/attendance')
            ->assertOk()
            ->assertSee('Asistencia')
            ->assertSee('Lista del día');
    }

    public function test_date_filter_must_be_a_valid_iso_date(): void
    {
        $this->from('/attendance')
            ->get('/attendance?date=2026-13-99')
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('date');
    }

    public function test_group_filter_must_exist(): void
    {
        $this->from('/attendance')
            ->get('/attendance?group_id=999')
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('group_id');
    }

    public function test_roster_lists_active_students_with_balance_and_available_classes(): void
    {
        $group = Group::factory()->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Valeria']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);

        $response = $this->get('/attendance');

        $response->assertOk()->assertSee('Valeria');

        $students = $response->viewData('students');

        $this->assertSame(1, $students->total());

        $row = $students->items()[0];

        $this->assertTrue($row->ticket->is($ticket));
        $this->assertSame(13, $row->ticket->credits_balance);
        $this->assertSame(0, $row->pending_justifications_count);
        $response->assertSee('13 clases');
        $response->assertSee('13 disponibles');
    }

    public function test_roster_subtracts_pending_justifications_from_available_classes(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);

        Attendance::factory()->for($ticket)->create([
            'date' => now()->toDateString(),
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => now()->addDays(15)->toDateString(),
        ]);

        $response = $this->get('/attendance');

        $response->assertOk();

        $row = $response->viewData('students')->items()[0];

        $this->assertSame(1, $row->pending_justifications_count);
        $response->assertSee('13 clases');
        $response->assertSee('12 disponibles');
        $response->assertSee('1 justificación pendiente');
    }

    public function test_roster_filters_by_group(): void
    {
        $branch = Branch::factory()->create();
        $groupType = GroupType::factory()->create(['name' => 'Juvenil Intermedio']);

        $centro = Group::factory()->for($branch)->for($groupType, 'groupType')->schedule('16:00:00', '17:00:00')->create();
        $norte = Group::factory()->for($branch)->for($groupType, 'groupType')->schedule('18:00:00', '19:00:00')->create();

        $ana = Student::factory()->forGroup($centro)->create(['name' => 'Ana Centro']);
        Ticket::factory()->for($ana)->create();

        $beto = Student::factory()->forGroup($norte)->create(['name' => 'Beto Norte']);
        Ticket::factory()->for($beto)->create();

        $response = $this->get('/attendance?group_id='.$centro->id);

        $response->assertOk()
            ->assertSee('Ana Centro')
            ->assertDontSee('Beto Norte');

        $this->assertSame(1, $response->viewData('students')->total());
    }

    public function test_roster_excludes_retired_students(): void
    {
        $group = Group::factory()->create();

        $active = Student::factory()->forGroup($group)->create(['name' => 'Activa']);
        Ticket::factory()->for($active)->create();

        $retired = Student::factory()->retired()->forGroup($group)->create(['name' => 'Retirada']);
        Ticket::factory()->for($retired)->create();

        $response = $this->get('/attendance');

        $response->assertOk()
            ->assertSee('Activa')
            ->assertDontSee('Retirada');

        $this->assertSame(1, $response->viewData('students')->total());
    }

    public function test_roster_shows_only_the_marks_of_the_selected_date(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'record_kind' => 'session',
            'attendance_type_code' => 'P',
        ]);

        $marked = $this->get('/attendance?date=2026-12-05');

        $marked->assertOk()->assertSee('Presente');

        $row = $marked->viewData('students')->items()[0];

        $this->assertCount(1, $row->ticket->attendances);
        $this->assertSame('P', $row->ticket->attendances->first()->attendance_type_code);

        $empty = $this->get('/attendance?date=2026-12-06');

        $empty->assertOk()->assertSee('Sin marca');

        $this->assertCount(0, $empty->viewData('students')->items()[0]->ticket->attendances);
    }

    public function test_roster_defaults_to_today_when_no_date_is_given(): void
    {
        $response = $this->get('/attendance');

        $response->assertOk();

        $this->assertSame(now()->toDateString(), $response->viewData('filters')['date']);
    }
}
