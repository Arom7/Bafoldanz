<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Group;
use App\Models\Student;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1-03 — Ruta base de tickets: responde y valida sus filtros mínimos.
 * F2-06 — Listado con saldo/estado y detalle con el historial de marcas.
 */
class TicketIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);
    }

    public function test_tickets_base_route_is_available(): void
    {
        $this->get('/tickets')
            ->assertOk()
            ->assertSee('Tickets')
            ->assertSee('Saldo de clases');
    }

    public function test_search_filter_is_limited_to_100_characters(): void
    {
        $this->from('/tickets')
            ->get('/tickets?search='.str_repeat('a', 101))
            ->assertRedirect('/tickets')
            ->assertSessionHasErrors('search');
    }

    public function test_list_shows_balance_and_student_status(): void
    {
        $group = Group::factory()->create();

        $active = Student::factory()->forGroup($group)->create(['name' => 'Ana Activa']);
        Ticket::factory()->for($active)->create(['credits_balance' => 8]);

        $retired = Student::factory()->retired()->forGroup($group)->create(['name' => 'Beto Retirado']);
        Ticket::factory()->for($retired)->create(['credits_balance' => 0]);

        $response = $this->get('/tickets');

        $response->assertOk()
            ->assertSee('Ana Activa')
            ->assertSee('Beto Retirado')
            ->assertSee('8 clases')
            ->assertSee('0 clases')
            ->assertSee('Activo')
            ->assertSee('Retirado');

        $this->assertSame(2, $response->viewData('tickets')->total());
    }

    public function test_list_searches_by_student_name_and_filters_by_status(): void
    {
        $group = Group::factory()->create();

        $active = Student::factory()->forGroup($group)->create(['name' => 'Ana Activa']);
        Ticket::factory()->for($active)->create();

        $retired = Student::factory()->retired()->forGroup($group)->create(['name' => 'Beto Retirado']);
        Ticket::factory()->for($retired)->create();

        $this->get('/tickets?search=Ana')
            ->assertOk()
            ->assertSee('Ana Activa')
            ->assertDontSee('Beto Retirado');

        $this->get('/tickets?status=active')
            ->assertOk()
            ->assertSee('Ana Activa')
            ->assertDontSee('Beto Retirado');

        $this->get('/tickets?status=retired')
            ->assertOk()
            ->assertSee('Beto Retirado')
            ->assertDontSee('Ana Activa');
    }

    public function test_list_is_paginated_in_ten_tickets(): void
    {
        Ticket::factory()->count(12)->create();

        $response = $this->get('/tickets');

        $response->assertOk();

        $tickets = $response->viewData('tickets');

        $this->assertSame(10, $tickets->perPage());
        $this->assertSame(12, $tickets->total());
        $this->assertCount(10, $tickets->items());

        $this->assertCount(2, $this->get('/tickets?page=2')->viewData('tickets')->items());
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

    public function test_detail_returns_not_found_for_unknown_ticket(): void
    {
        $this->get('/tickets/999999')->assertNotFound();
    }
}
