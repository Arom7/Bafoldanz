<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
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

        $this->director = User::factory()->create();
        config(['payments.received_by_id' => $this->director->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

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

        $firstPage->assertOk();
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
