<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * P2 — Listado de pagos: estado del mes, totales, historial, filtros,
 * paginación y validación del mes.
 */
class PaymentIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00', 'America/La_Paz'));
        Carbon::setLocale('es');

        $this->director = User::factory()->create();
        config(['payments.received_by_id' => $this->director->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Carbon::setLocale('en');

        parent::tearDown();
    }

    public function test_index_uses_the_current_month_in_la_paz_by_default(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-01 02:00:00', 'UTC'));

        $this->get('/payments')
            ->assertOk()
            ->assertSee('Pagos')
            ->assertViewHas('filters', fn (array $filters): bool => $filters['month'] === '2026-12');
    }

    public function test_navigation_tab_for_payments_is_active_on_index_and_create(): void
    {
        $index = $this->get('/payments?month=2026-12')->assertOk()->getContent();
        $create = $this->get('/payments/create')->assertOk()->getContent();
        $pattern = '#<a class="tab\s+active\s*" href="'.preg_quote(route('payments.index'), '#').'"#';

        $this->assertMatchesRegularExpression($pattern, $index);
        $this->assertMatchesRegularExpression($pattern, $create);
        $this->assertSame(1, preg_match_all('/class="tab\s+active/', $index));
        $this->assertSame(1, preg_match_all('/class="tab\s+active/', $create));
    }

    public function test_index_shows_month_status_summary_and_recent_history(): void
    {
        $paid = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($paid->ticket)->create([
            'month' => '2026-12',
            'amount' => '120.00',
        ]);
        $this->studentWithTicket(['name' => 'Beto']);

        $voided = $this->studentWithTicket(['name' => 'Carla']);
        Payment::factory()->for($voided->ticket)->voided()->create([
            'month' => '2026-12',
            'amount' => '999.00',
            'paid_at' => '2026-12-17',
        ]);

        $response = $this->get('/payments?month=2026-12');

        $response->assertOk()
            ->assertViewHas('filters', fn (array $filters): bool => $filters['month'] === '2026-12')
            ->assertViewHas('summary', [
                'paid' => 1,
                'pending' => 2,
                'collected' => '120.00',
            ]);

        $students = $response->viewData('students');
        $this->assertSame(3, $students->total());
        $this->assertSame(
            ['Ana' => 'paid', 'Beto' => 'pending', 'Carla' => 'pending'],
            $students->getCollection()->pluck('payment_status', 'name')->all(),
        );

        $recentPayments = $response->viewData('recentPayments');
        $this->assertCount(1, $recentPayments);
        $this->assertSame('Ana', $recentPayments->first()->ticket->student->name);
    }

    public function test_index_renders_the_month_selector_summary_cards_and_status_filters(): void
    {
        $student = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($student->ticket)->create([
            'month' => '2026-12',
            'amount' => '120.00',
        ]);

        $this->get('/payments?month=2026-12&status=pending')
            ->assertOk()
            ->assertSee('Registrar pago')
            ->assertSee('Pagados')
            ->assertSee('Pendientes')
            ->assertSee('Recaudado')
            ->assertSee('Bs. 120,00')
            ->assertSeeHtml('id="payments-month"')
            ->assertSeeHtml('name="month"')
            ->assertSeeHtml('value="2026-12" selected')
            ->assertSeeHtml('data-filter-input="month"')
            ->assertSeeHtml('data-filter-auto-submit')
            ->assertSeeHtml('data-filter-reset="keep"')
            ->assertSeeHtml('data-filter-pill="status" data-filter-value="pending"')
            ->assertSeeHtml('data-filter-pill="status" data-filter-value="paid"');
    }

    public function test_index_renders_monthly_cards_with_group_amount_status_last_paid_month_and_cobrar_link(): void
    {
        $centro = Branch::factory()->centro()->create();
        $groupType = GroupType::factory()->create(['name' => 'Juvenil Avanzado']);
        $group = Group::factory()->for($centro)->for($groupType)->create();

        $ana = $this->studentWithTicket(['name' => 'Ana', 'fee' => '120.00'], $group);
        Payment::factory()->for($ana->ticket)->create([
            'month' => '2026-12',
            'amount' => '120.00',
        ]);

        $beto = $this->studentWithTicket(['name' => 'Beto', 'fee' => '90.00'], $group);

        $this->get('/payments?month=2026-12')
            ->assertOk()
            ->assertSee('Listado mensual')
            ->assertSee('Ana')
            ->assertSee('Beto')
            ->assertSee('Juvenil Avanzado')
            ->assertSee('Centro')
            ->assertSee('Bs. 120,00')
            ->assertSee('Bs. 90,00')
            ->assertSee('Pagado')
            ->assertSee('Pendiente')
            ->assertSee('diciembre 2026')
            ->assertSee('Sin pagos previos')
            ->assertSee('href="'.route('payments.create', ['student_id' => $ana->id]).'"', false)
            ->assertSee('href="'.route('payments.create', ['student_id' => $beto->id]).'"', false);
    }

    public function test_index_renders_empty_states_for_the_month_and_pending_filter(): void
    {
        $this->get('/payments?month=2026-12')
            ->assertOk()
            ->assertSee('Sin pagos este mes')
            ->assertSee('Sin pagos recientes');

        $this->get('/payments?month=2026-12&status=pending')
            ->assertOk()
            ->assertSee('No hay pendientes');
    }

    public function test_index_renders_recent_history_with_date_student_month_amount_method_and_director(): void
    {
        $director = User::factory()->create(['name' => 'Directora Rosa']);
        $ana = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($ana->ticket)->create([
            'month' => '2026-12',
            'amount' => '120.00',
            'method' => 'Pago por QR',
            'paid_at' => '2026-12-17',
            'received_by' => $director->id,
        ]);

        $voided = $this->studentWithTicket(['name' => 'Carla']);
        Payment::factory()->for($voided->ticket)->voided()->create([
            'month' => '2026-12',
            'amount' => '999.00',
            'method' => 'Efectivo',
            'paid_at' => '2026-12-18',
            'received_by' => $director->id,
        ]);

        $this->get('/payments?month=2026-12')
            ->assertOk()
            ->assertSee('Historial reciente')
            ->assertSee('diciembre 2026')
            ->assertSee('Pago por QR')
            ->assertSee('17/12/2026')
            ->assertSee('Directora Rosa')
            ->assertSee('Bs. 120,00')
            ->assertDontSee('Bs. 999,00');
    }

    public function test_index_applies_search_status_branch_and_group_filters(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $groupCentro = Group::factory()->for($centro)->create();
        $groupNorte = Group::factory()->for($norte)->create();

        $ana = $this->studentWithTicket(['name' => 'Ana Centro'], $groupCentro);
        Payment::factory()->for($ana->ticket)->create(['month' => '2026-12']);

        $this->studentWithTicket(['name' => 'Beto Centro'], $groupCentro);
        $this->studentWithTicket(['name' => 'Carla Norte'], $groupNorte);

        $paid = $this->get('/payments?month=2026-12&status=paid&branch_id='.$centro->id);
        $paid->assertOk();
        $this->assertSame(['Ana Centro'], $paid->viewData('students')->getCollection()->pluck('name')->all());

        $pending = $this->get('/payments?month=2026-12&status=pending&branch_id='.$centro->id);
        $pending->assertOk();
        $this->assertSame(['Beto Centro'], $pending->viewData('students')->getCollection()->pluck('name')->all());

        $search = $this->get('/payments?month=2026-12&search=Norte&branch_id='.$norte->id.'&group_id='.$groupNorte->id);
        $search->assertOk();
        $this->assertSame(['Carla Norte'], $search->viewData('students')->getCollection()->pluck('name')->all());
        $this->assertSame('Norte', $search->viewData('filters')['search']);
        $this->assertSame((string) $norte->id, (string) $search->viewData('filters')['branch_id']);
    }

    public function test_index_paginates_ten_items_and_keeps_filters_across_pages(): void
    {
        $centro = Branch::factory()->centro()->create();
        $group = Group::factory()->for($centro)->create();

        foreach (range(1, 12) as $index) {
            $this->studentWithTicket(['name' => sprintf('Alumno %02d', $index)], $group);
        }

        $query = 'month=2026-12&search=Alumno&branch_id='.$centro->id.'&status=pending';

        $firstPage = $this->get('/payments?'.$query);
        $paginator = $firstPage->viewData('students');

        $firstPage->assertOk()
            ->assertSee('Página 1 de 2')
            ->assertSee('Siguiente');
        $this->assertSame(10, $paginator->perPage());
        $this->assertSame(12, $paginator->total());
        $this->assertSame(1, $paginator->currentPage());
        $this->assertStringContainsString('month=2026-12', $paginator->nextPageUrl());
        $this->assertStringContainsString('search=Alumno', $paginator->nextPageUrl());
        $this->assertStringContainsString('branch_id='.$centro->id, $paginator->nextPageUrl());
        $this->assertStringContainsString('status=pending', $paginator->nextPageUrl());
        $this->assertStringContainsString('page=2', $paginator->nextPageUrl());

        $secondPage = $this->get('/payments?'.$query.'&page=2');
        $this->assertSame(2, $secondPage->viewData('students')->currentPage());
        $this->assertSame(
            ['Alumno 11', 'Alumno 12'],
            $secondPage->viewData('students')->getCollection()->pluck('name')->all(),
        );
    }

    public function test_index_rejects_invalid_and_future_months(): void
    {
        $this->from('/payments')
            ->get('/payments?month=2026-13')
            ->assertRedirect('/payments')
            ->assertSessionHasErrors('month');

        $this->from('/payments')
            ->get('/payments?month=2027-01')
            ->assertRedirect('/payments')
            ->assertSessionHasErrors('month');
    }

    private function studentWithTicket(array $attributes = [], ?Group $group = null): Student
    {
        $student = $group !== null
            ? Student::factory()->forGroup($group)->create($attributes)
            : Student::factory()->create($attributes);

        Ticket::factory()->for($student)->create();

        return $student;
    }
}
