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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F1-03 — Ruta base de asistencia: responde y valida sus filtros mínimos.
 * F2-05 — Pase de lista: filtro por grupo, saldo y estado por ticket.
 * Rediseño VS-1 — Filtros de sede y búsqueda por nombre resueltos en backend.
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

    public function test_date_filter_renders_the_calendar_component(): void
    {
        $this->get('/attendance?date=2026-12-10')
            ->assertOk()
            ->assertSeeHtml('data-date-picker')
            ->assertSeeHtml('id="attendance-date"')
            ->assertSeeHtml('name="date"')
            ->assertSeeHtml('value="2026-12-10"')
            ->assertSeeHtml('data-filter-input="date"')
            ->assertSeeHtml('data-filter-auto-submit')
            ->assertSee('Fecha del pase de lista');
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

    public function test_search_filter_is_limited_to_100_characters(): void
    {
        $this->from('/attendance')
            ->get('/attendance?search='.str_repeat('a', 101))
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('search');
    }

    public function test_branch_filter_must_exist(): void
    {
        $this->from('/attendance')
            ->get('/attendance?branch_id=999')
            ->assertRedirect('/attendance')
            ->assertSessionHasErrors('branch_id');
    }

    public function test_index_exposes_the_branches_catalog(): void
    {
        $norte = Branch::factory()->norte()->create();
        $centro = Branch::factory()->centro()->create();

        $response = $this->get('/attendance');

        $response->assertOk();

        $branches = $response->viewData('branches');

        $this->assertSame([$centro->id, $norte->id], $branches->pluck('id')->all());
    }

    public function test_group_catalog_is_filtered_by_the_selected_branch(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();

        $centroGroup = Group::factory()->for($centro)->create();
        $norteGroup = Group::factory()->for($norte)->create();

        $response = $this->get('/attendance?branch_id='.$centro->id);

        $response->assertOk();

        $groups = $response->viewData('groups');

        $this->assertSame([$centroGroup->id], $groups->pluck('id')->all());
        $this->assertNotContains($norteGroup->id, $groups->pluck('id')->all());
    }

    public function test_filters_panel_marks_the_selected_branch_and_group(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();

        $response = $this->get('/attendance?'.http_build_query([
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Ana',
            'date' => '2026-12-05',
        ]));

        $response->assertOk()
            ->assertSee('data-filter-form', false)
            ->assertSee('data-filter-clear-target="attendance-filters"', false)
            ->assertSee('data-filter-auto-submit', false)
            ->assertSee('data-filter-reset="keep"', false)
            ->assertSee('id="attendance-search"', false)
            ->assertSee('id="attendance-date"', false)
            ->assertSee('name="branch_id" value="'.$branch->id.'"', false)
            ->assertSee('name="group_id" value="'.$group->id.'"', false)
            ->assertSee('type="search" value="Ana"', false)
            ->assertSee('type="date" value="2026-12-05"', false)
            ->assertDontSee('data-filter-pill="status"', false);

        $html = $response->getContent();
        $branchId = preg_quote((string) $branch->id, '/');
        $groupId = preg_quote((string) $group->id, '/');

        $this->assertMatchesRegularExpression(
            '/data-filter-pill="branch"\s+data-filter-value="'.$branchId.'"\s+aria-pressed="true"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/data-group-filter="'.$groupId.'"\s+data-group-branch="'.$branchId.'"\s+aria-pressed="true"/',
            $html
        );
        $this->assertMatchesRegularExpression('/data-filter-pill="branch"\s+data-filter-value=""\s+aria-pressed="false"/', $html);
        $this->assertMatchesRegularExpression('/data-group-filter=""\s+aria-pressed="false"/', $html);
    }

    public function test_filters_panel_marks_all_options_when_no_filter_is_active(): void
    {
        Branch::factory()->centro()->create();

        $response = $this->get('/attendance');

        $response->assertOk();

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/data-filter-pill="branch"\s+data-filter-value=""\s+aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/data-group-filter=""\s+aria-pressed="true"/', $html);
    }

    public function test_roster_filters_by_branch(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();

        $ana = Student::factory()->forGroup(Group::factory()->for($centro)->create())->create(['name' => 'Ana Centro']);
        Ticket::factory()->for($ana)->create();

        $beto = Student::factory()->forGroup(Group::factory()->for($norte)->create())->create(['name' => 'Beto Norte']);
        Ticket::factory()->for($beto)->create();

        $response = $this->get('/attendance?branch_id='.$centro->id);

        $response->assertOk()
            ->assertSee('Ana Centro')
            ->assertDontSee('Beto Norte');

        $this->assertSame(1, $response->viewData('students')->total());
    }

    public function test_roster_filters_by_student_name(): void
    {
        $group = Group::factory()->create();

        $ana = Student::factory()->forGroup($group)->create(['name' => 'Ana Quispe']);
        Ticket::factory()->for($ana)->create();

        $beto = Student::factory()->forGroup($group)->create(['name' => 'Beto Mamani']);
        Ticket::factory()->for($beto)->create();

        $response = $this->get('/attendance?search=Quispe');

        $response->assertOk()
            ->assertSee('Ana Quispe')
            ->assertDontSee('Beto Mamani');

        $this->assertSame(1, $response->viewData('students')->total());
    }

    public function test_roster_combines_branch_group_and_search_filters(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();

        $centroGroup = Group::factory()->for($centro)->create();
        $norteGroup = Group::factory()->for($norte)->create();

        $match = Student::factory()->forGroup($centroGroup)->create(['name' => 'Ana Quispe']);
        Ticket::factory()->for($match)->create();

        $sameBranch = Student::factory()->forGroup($centroGroup)->create(['name' => 'Beto Mamani']);
        Ticket::factory()->for($sameBranch)->create();

        $sameName = Student::factory()->forGroup($norteGroup)->create(['name' => 'Ana Condori']);
        Ticket::factory()->for($sameName)->create();

        $response = $this->get('/attendance?'.http_build_query([
            'branch_id' => $centro->id,
            'group_id' => $centroGroup->id,
            'search' => 'Quispe',
        ]));

        $response->assertOk()
            ->assertSee('Ana Quispe')
            ->assertDontSee('Beto Mamani')
            ->assertDontSee('Ana Condori');

        $this->assertSame(1, $response->viewData('students')->total());
    }

    public function test_pagination_links_keep_the_attendance_filters(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();

        foreach (range(1, 16) as $i) {
            $student = Student::factory()->forGroup($group)->create(['name' => sprintf('Bailarín %02d', $i)]);
            Ticket::factory()->for($student)->create();
        }

        $response = $this->get('/attendance?'.http_build_query([
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Bailarín',
            'date' => '2026-12-05',
        ]));

        $response->assertOk();

        $students = $response->viewData('students');

        $this->assertSame(16, $students->total());
        $this->assertCount(15, $students->items());

        $nextPageUrl = $students->nextPageUrl();

        $this->assertStringContainsString('branch_id='.$branch->id, $nextPageUrl);
        $this->assertStringContainsString('group_id='.$group->id, $nextPageUrl);
        $this->assertStringContainsString('search=Bailar', $nextPageUrl);
        $this->assertStringContainsString('date=2026-12-05', $nextPageUrl);
    }

    public function test_card_offers_a_real_form_to_mark_attendance_with_the_filter_context(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Ana Quispe']);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);

        $response = $this->get('/attendance?'.http_build_query([
            'date' => '2026-12-05',
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Quispe',
        ]));

        $response->assertOk()
            ->assertSee('Asistencia')
            ->assertSee('action="'.route('attendance.store').'"', false)
            ->assertSee('name="ticket_id" value="'.$ticket->id.'"', false)
            ->assertSee('name="date" value="2026-12-05"', false)
            ->assertSee('name="attendance_type_code" value="P"', false)
            ->assertSee('name="branch_id" value="'.$branch->id.'"', false)
            ->assertSee('name="group_id" value="'.$group->id.'"', false)
            ->assertSee('name="search" value="Quispe"', false);
    }

    public function test_card_links_the_balance_to_the_student_ticket(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 7]);

        $this->get('/attendance?date=2026-12-05')
            ->assertOk()
            ->assertSee('href="'.e(route('tickets.show', [$ticket, 'date' => '2026-12-05'])).'"', false);
    }

    public function test_each_card_links_to_its_own_ticket(): void
    {
        $group = Group::factory()->create();
        $tickets = collect(['Ana', 'Beto', 'Carla'])->map(function (string $name) use ($group): Ticket {
            $student = Student::factory()->forGroup($group)->create(['name' => $name]);

            return Ticket::factory()->for($student)->create(['credits_balance' => 5]);
        });

        $paths = array_map(
            fn (string $href): string => parse_url($href, PHP_URL_PATH),
            $this->ticketLinks($this->get('/attendance?date=2026-12-05')->assertOk()->getContent())
        );

        $this->assertCount(3, $paths);
        $this->assertCount(3, array_unique($paths));

        foreach ($tickets as $ticket) {
            $this->assertContains('/tickets/'.$ticket->id, $paths);
        }
    }

    public function test_ticket_chip_carries_the_attendance_context(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();
        $student = Student::factory()->forGroup($group)->create(['name' => 'Ana Quispe']);
        Ticket::factory()->for($student)->create(['credits_balance' => 5]);

        $context = [
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Ana',
            'date' => '2026-12-05',
        ];

        $links = $this->ticketLinks($this->get('/attendance?'.http_build_query($context))->assertOk()->getContent());

        $this->assertCount(1, $links);

        parse_str((string) parse_url($links[0], PHP_URL_QUERY), $query);

        $this->assertEquals($context, $query);
    }

    public function test_ticket_chip_and_back_link_round_trip_keeps_the_roster_context(): void
    {
        $branch = Branch::factory()->centro()->create();
        $group = Group::factory()->for($branch)->create();

        foreach (range(1, 16) as $i) {
            $student = Student::factory()->forGroup($group)->create(['name' => sprintf('Bailarín %02d', $i)]);
            Ticket::factory()->for($student)->create(['credits_balance' => 5]);
        }

        $context = [
            'branch_id' => $branch->id,
            'group_id' => $group->id,
            'search' => 'Bailarín',
            'page' => 2,
            'date' => '2026-12-05',
        ];

        $links = $this->ticketLinks($this->get('/attendance?'.http_build_query($context))->assertOk()->getContent());

        $this->assertCount(1, $links);

        $back = $this->get($links[0])->assertOk()->viewData('returnContext');

        $this->assertEquals($context, $back);

        $response = $this->get(route('attendance.index', $back))->assertOk();

        $this->assertSame(2, $response->viewData('students')->currentPage());
        $this->assertCount(1, $this->ticketLinks($response->getContent()));
    }

    public function test_every_visited_ticket_can_be_opened_after_going_back(): void
    {
        $group = Group::factory()->create();

        foreach (['Ana', 'Beto'] as $name) {
            $student = Student::factory()->forGroup($group)->create(['name' => $name]);
            Ticket::factory()->for($student)->create(['credits_balance' => 5]);
        }

        $first = $this->ticketLinks($this->get('/attendance?date=2026-12-05')->getContent());

        $this->assertCount(2, $first);

        foreach ($first as $link) {
            $detail = $this->get($link)->assertOk();

            $this->get(route('attendance.index', $detail->viewData('returnContext')))->assertOk();
        }
    }

    public function test_ticket_links_do_not_add_queries_per_student(): void
    {
        $group = Group::factory()->create();

        $queries = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/attendance?date=2026-12-05')->assertOk();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 2) as $i) {
            Ticket::factory()->for(Student::factory()->forGroup($group)->create())->create();
        }

        $few = $queries();

        foreach (range(1, 10) as $i) {
            Ticket::factory()->for(Student::factory()->forGroup($group)->create())->create();
        }

        $this->assertSame($few, $queries());
    }

    public function test_reloading_the_roster_is_stable(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        Ticket::factory()->for($student)->create(['credits_balance' => 5]);

        foreach (range(1, 3) as $i) {
            $this->get('/attendance?date=2026-12-05')->assertOk();
        }

        $this->get('/attendance?date=2026-12-05&page=99')
            ->assertOk()
            ->assertSee('Sin bailarines');
    }

    public function test_students_without_ticket_are_not_listed_and_do_not_break_the_page(): void
    {
        Student::factory()->forGroup(Group::factory()->create())->create(['name' => 'Sin Ticket']);

        $this->get('/attendance?date=2026-12-05')
            ->assertOk()
            ->assertDontSee('Sin Ticket');
    }

    public function test_flash_modal_is_shown_once_after_registering_a_mark(): void
    {
        $group = Group::factory()->create();
        $student = Student::factory()->forGroup($group)->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 5]);

        $this->followingRedirects()
            ->post(route('attendance.store'), [
                'ticket_id' => $ticket->id,
                'date' => '2026-12-05',
                'attendance_type_code' => 'P',
                'group_id' => $group->id,
            ])
            ->assertOk()
            ->assertSee('Asistencia registrada');

        $reload = $this->get('/attendance?date=2026-12-05&group_id='.$group->id)->assertOk();

        $reload->assertSee('data-flash-modal=""', false)
            ->assertDontSee('Asistencia registrada');
        $this->assertCount(1, $this->ticketLinks($reload->getContent()));
    }

    public function test_card_offers_a_correction_form_when_a_mark_exists(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);
        $mark = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'P',
        ]);

        $response = $this->get('/attendance?date=2026-12-05');

        $response->assertOk()
            ->assertSee('Corregir')
            ->assertSee('data-current-code="P"', false)
            ->assertSee('action="'.route('attendance.correct', $mark).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('data-correct-type', false);
    }

    public function test_card_offers_correction_for_non_attendance_marks(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'F',
        ]);

        $this->get('/attendance?date=2026-12-05')
            ->assertOk()
            ->assertSee('Corregir')
            ->assertSee('data-current-code="F"', false);
    }

    public function test_makeup_marks_are_not_offered_for_correction(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 12]);

        Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'R',
        ]);

        $this->get('/attendance?date=2026-12-05')
            ->assertOk()
            ->assertDontSee('data-correct-attendance', false)
            ->assertDontSee('data-correct-type', false);
    }

    public function test_card_without_classes_does_not_offer_the_attendance_form(): void
    {
        $student = Student::factory()->forGroup(Group::factory()->create())->create();
        Ticket::factory()->for($student)->create(['credits_balance' => 0]);

        $this->get('/attendance?date=2026-12-05')
            ->assertOk()
            ->assertSee('Sin clases')
            ->assertDontSee('name="ticket_id"', false);
    }

    /**
     * Enlaces al detalle de ticket presentes en el HTML del pase de lista.
     *
     * @return array<int, string>
     */
    private function ticketLinks(string $html): array
    {
        preg_match_all('/href="([^"]*\/tickets\/\d+[^"]*)"/', $html, $matches);

        return array_map(html_entity_decode(...), $matches[1]);
    }
}
