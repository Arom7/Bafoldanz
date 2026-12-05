<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F1-03 — Ruta base de tickets: responde y valida sus filtros mínimos.
 */
class TicketIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_tickets_base_route_is_available(): void
    {
        $this->get('/tickets')
            ->assertOk()
            ->assertSee('Tickets')
            ->assertSee('Tickets en preparación');
    }

    public function test_search_filter_is_limited_to_100_characters(): void
    {
        $this->from('/tickets')
            ->get('/tickets?search='.str_repeat('a', 101))
            ->assertRedirect('/tickets')
            ->assertSessionHasErrors('search');
    }
}
