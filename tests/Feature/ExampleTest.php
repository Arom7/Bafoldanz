<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Durante F2a la raíz redirige al listado de alumnos.
     */
    public function test_the_application_redirects_root_to_students(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/students');
    }
}
