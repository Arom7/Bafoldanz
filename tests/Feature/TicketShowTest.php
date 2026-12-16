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
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F2-06 — Detalle del ticket con el historial de marcas.
 * Retiro del listado `/tickets`: el detalle se abre desde Asistencia y su
 * botón «Volver» reconstruye el contexto del pase de lista.
 */
class TicketShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_detail_renders_the_ticket_structure_with_real_student_data(): void
    {
        $branch = Branch::factory()->centro()->create();
        $type = GroupType::factory()->create(['name' => 'Caporales Infantil']);
        $group = Group::factory()->for($branch)->for($type)->schedule('16:00:00', '17:30:00')->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Ana Quispe']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 8]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'P',
        ]);

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk()
            ->assertSee('Volver a Asistencia')
            ->assertSee('href="'.route('attendance.index').'"', false)
            ->assertSee('Ticket Digital de Clases')
            ->assertSee('Ana Quispe')
            ->assertSee('AQ')
            ->assertSee('Caporales Infantil')
            ->assertSee('Centro')
            ->assertSee('16:00–17:30')
            ->assertSee('Activo')
            ->assertSee('Saldo de clases')
            ->assertSee('1 usada')
            ->assertSee('8 libres')
            ->assertSee('Grilla de 9 clases')
            ->assertSee('Historial de asistencias')
            ->assertSee('05/12/2026');
    }

    public function test_detail_available_classes_discount_pending_justifications(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 9]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-02',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-17',
        ]);

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk()
            ->assertSee('data-available-classes="8"', false)
            ->assertSee('data-pending-reservations="1"', false);
    }

    public function test_detail_renders_class_grid_from_consumed_marks_and_balance(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 8]);

        foreach (range(1, 4) as $day) {
            Attendance::factory()->for($ticket)->create([
                'date' => sprintf('2026-12-%02d', $day),
                'attendance_type_code' => 'P',
            ]);
        }

        // Las marcas sin consumo no suman clases usadas.
        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'S',
        ]);

        $response = $this->get(route('tickets.show', $ticket));
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('data-used-credits="4"', false)
            ->assertSee('data-total-credits="12"', false)
            ->assertSee('data-available-classes="8"', false)
            ->assertSee('4 usadas')
            ->assertSee('8 libres');

        $this->assertSame(4, substr_count($html, 'data-class-slot="used"'));
        $this->assertSame(8, substr_count($html, 'data-class-slot="free"'));
        $this->assertSame(0, substr_count($html, 'data-class-slot="reserved"'));
    }

    public function test_detail_grid_marks_a_class_reserved_by_a_pending_justification(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 9]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-02',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-17',
        ]);

        $response = $this->get(route('tickets.show', $ticket));
        $html = $response->getContent();

        $response->assertOk()
            ->assertSee('data-used-credits="0"', false)
            ->assertSee('data-total-credits="9"', false)
            ->assertSee('data-available-classes="8"', false)
            ->assertSee('data-pending-reservations="1"', false)
            ->assertSee('8 libres')
            ->assertSee('1 reservada')
            ->assertSee('se consumen con la reposición');

        $this->assertSame(0, substr_count($html, 'data-class-slot="used"'));
        $this->assertSame(8, substr_count($html, 'data-class-slot="free"'));
        $this->assertSame(1, substr_count($html, 'data-class-slot="reserved"'));
    }

    public function test_detail_grid_without_balance_shows_an_empty_state(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 0]);

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk()
            ->assertSee('Sin clases en el ticket.')
            ->assertDontSee('data-class-slot=', false);
    }

    public function test_detail_shows_history_and_pending_justification(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create(['name' => 'Valeria']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 9]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-01',
            'attendance_type_code' => 'P',
        ]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-02',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-17',
        ]);

        $response = $this->get(route('tickets.show', $ticket));

        $response->assertOk()
            ->assertSee('Valeria')
            ->assertSee('Presente')
            ->assertSee('Falta justificada')
            ->assertSee('Pendiente')
            ->assertSee('17/12/2026')
            ->assertSee('−1 clase');

        $data = $response->viewData('ticket');

        $this->assertCount(2, $data->attendances);
        $this->assertSame(1, $data->pending_justifications_count);
    }

    public function test_detail_links_a_makeup_to_its_justification(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 8]);

        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-02',
            'attendance_type_code' => 'J',
            'makeup_status' => 'completed',
            'expired_at' => '2026-12-17',
        ]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-03',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Reposición')
            ->assertSee('Repuesta')
            ->assertSee('Repone la falta del 02/12/2026');
    }

    public function test_detail_shows_a_followup_mark_for_an_expired_justification(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);

        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'J',
            'makeup_status' => 'expired',
            'expired_at' => '2026-12-20',
        ]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-20',
            'record_kind' => 'followup',
            'attendance_type_code' => 'F',
            'makeup_attendance_id' => $justification->id,
        ]);

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Seguimiento')
            ->assertSee('Vencida')
            ->assertSee('Cierra la falta del 05/12/2026');
    }

    public function test_detail_shows_empty_state_without_marks(): void
    {
        $student = Student::factory()->create();
        $ticket = Ticket::factory()->for($student)->create();

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Sin marcas');
    }

    public function test_tickets_listing_route_no_longer_exists(): void
    {
        $this->get('/tickets')->assertNotFound();

        $this->assertFalse(Route::has('tickets.index'));
        $this->assertTrue(Route::has('tickets.show'));
    }

    public function test_navigation_only_offers_students_and_attendance(): void
    {
        $this->get('/students')
            ->assertOk()
            ->assertSee('href="'.route('attendance.index').'"', false)
            ->assertDontSee('Tickets</span>', false);
    }

    public function test_attendance_tab_stays_active_on_the_ticket_detail(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create();

        $html = $this->get(route('tickets.show', $ticket))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '#class="tab\s+active\s*"\s+href="'.preg_quote(route('attendance.index'), '#').'"#',
            $html
        );
        $this->assertSame(1, preg_match_all('/class="tab\s+active/', $html));
    }

    public function test_back_link_without_context_points_to_the_plain_attendance_index(): void
    {
        $ticket = Ticket::factory()->for(Student::factory()->forGroup(Group::factory()->create()))->create();

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Volver a Asistencia')
            ->assertSee('href="'.route('attendance.index').'"', false);
    }

    public function test_back_link_rebuilds_the_attendance_context(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $ticket = Ticket::factory()->for(Student::factory()->forGroup($group))->create();

        $expected = route('attendance.index', [
            'search' => 'Ana',
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'page' => 2,
            'date' => '2026-12-05',
        ]);

        $this->get(route('tickets.show', [
            $ticket,
            'date' => '2026-12-05',
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Ana',
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('href="'.e($expected).'"', false);
    }

    public function test_back_link_omits_empty_context_values(): void
    {
        $ticket = Ticket::factory()->for(Student::factory()->forGroup(Group::factory()->create()))->create();

        $this->get(route('tickets.show', [$ticket, 'search' => '', 'date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('href="'.e(route('attendance.index', ['date' => '2026-12-05'])).'"', false);
    }

    public function test_back_link_ignores_unknown_parameters(): void
    {
        $ticket = Ticket::factory()->for(Student::factory()->forGroup(Group::factory()->create()))->create();

        $this->get(route('tickets.show', [$ticket, 'return' => 'https://externo.test']))
            ->assertOk()
            ->assertDontSee('externo.test')
            ->assertSee('href="'.route('attendance.index').'"', false);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidContexts(): array
    {
        return [
            'fecha mal formada' => [['date' => '05-12-2026'], 'date'],
            'sede inexistente' => [['branch_id' => 999999], 'branch_id'],
            'grupo inexistente' => [['group_id' => 999999], 'group_id'],
            'búsqueda demasiado larga' => [['search' => str_repeat('a', 101)], 'search'],
            'página cero' => [['page' => 0], 'page'],
        ];
    }

    #[DataProvider('invalidContexts')]
    public function test_invalid_context_redirects_to_attendance_with_a_validation_error(array $context, string $field): void
    {
        $ticket = Ticket::factory()->for(Student::factory()->forGroup(Group::factory()->create()))->create();

        $this->get(route('tickets.show', [$ticket, ...$context]))
            ->assertRedirect(route('attendance.index'))
            ->assertSessionHasErrors($field);
    }

    public function test_attendance_shows_the_error_modal_after_an_invalid_ticket_context(): void
    {
        $ticket = Ticket::factory()->for(Student::factory()->forGroup(Group::factory()->create()))->create();

        $this->followingRedirects()
            ->get(route('tickets.show', [$ticket, 'date' => 'ayer']))
            ->assertOk()
            ->assertSee('data-flash-modal="', false)
            ->assertSee('No se pudo completar');
    }

    public function test_detail_returns_not_found_for_unknown_ticket(): void
    {
        $this->get('/tickets/999999')->assertNotFound();
    }
}
