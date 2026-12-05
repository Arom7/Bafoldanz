<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1-03 — Ruta base de asistencia: responde y valida sus filtros mínimos.
 */
class AttendanceIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_base_route_is_available(): void
    {
        $this->get('/attendance')
            ->assertOk()
            ->assertSee('Asistencia')
            ->assertSee('Pase de lista en preparación');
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
}
