<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Payment;
use App\Models\Ticket;
use Database\Seeders\AttendanceTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T4 — Los flujos que no necesitan el costo del catálogo (`J` y `R`) no
 * deben consultar `attendance_types`; las marcas de clase sí lo necesitan
 * una sola vez.
 */
class AttendanceQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AttendanceTypeSeeder::class);

        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00', 'America/La_Paz'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_registering_a_justification_does_not_query_the_type_catalog(): void
    {
        $ticket = $this->ticketWithPayment();

        $queries = $this->typeQueries(fn () => $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'attendance_type_code' => 'J',
        ])->assertSessionHasNoErrors());

        $this->assertSame([], $queries);
    }

    public function test_registering_a_makeup_does_not_query_the_type_catalog(): void
    {
        $ticket = Ticket::factory()->create();
        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'record_kind' => 'session',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-20',
        ]);

        $queries = $this->typeQueries(fn () => $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-10',
            'attendance_type_code' => 'R',
            'makeup_attendance_id' => $justification->id,
        ])->assertSessionHasNoErrors());

        $this->assertSame([], $queries);
    }

    public function test_registering_a_session_mark_queries_the_type_catalog_once(): void
    {
        $ticket = Ticket::factory()->create();

        $queries = $this->typeQueries(fn () => $this->post('/attendance', [
            'ticket_id' => $ticket->id,
            'date' => '2026-12-05',
            'attendance_type_code' => 'P',
        ])->assertSessionHasNoErrors());

        $this->assertCount(1, $queries);
    }

    /**
     * SQL de las consultas que tocan el catálogo durante `$action`.
     *
     * @return list<string>
     */
    private function typeQueries(callable $action): array
    {
        $queries = [];

        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'attendance_types')) {
                $queries[] = $query->sql;
            }
        });

        $action();

        return $queries;
    }

    private function ticketWithPayment(): Ticket
    {
        $ticket = Ticket::factory()->create();

        Payment::factory()->for($ticket->student)->create([
            'month' => '2026-12-01',
            'paid_at' => '2026-12-01',
        ]);

        return $ticket;
    }
}
