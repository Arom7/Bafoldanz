<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * La raíz muestra la landing pública con los contenidos configurados.
     */
    public function test_the_application_shows_the_public_landing(): void
    {
        $landing = config('landing');

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee($landing['brand']['name'])
            ->assertSee($landing['hero']['title'])
            ->assertSee($landing['dances']['items'][0]['name'])
            ->assertSee($landing['brand']['logo'])
            ->assertSee($landing['contact']['title'])
            ->assertSee($landing['whatsapp_cta'])
            ->assertSee($landing['whatsapp'], false)
            ->assertSee(rawurlencode($landing['whatsapp_message']), false)
            ->assertSee(route('students.create'), false);
    }
}
