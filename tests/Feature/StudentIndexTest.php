<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F2a.1 — Listado server-side: orden, filtros y paginación fija en 10.
 */
class StudentIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_students_ordered_by_name_with_pagination(): void
    {
        foreach (range(1, 12) as $i) {
            Student::factory()->create(['name' => sprintf('Bailarín %02d', $i)]);
        }

        $response = $this->get('/students');

        $response->assertOk();

        $students = $response->viewData('students');

        $this->assertSame(10, $students->perPage());
        $this->assertSame(12, $students->total());
        $this->assertCount(10, $students->items());
        $this->assertSame('Bailarín 01', $students->items()[0]->name);
        $this->assertSame('Bailarín 10', $students->items()[9]->name);

        $secondPage = $this->get('/students?page=2');

        $secondPage->assertOk();
        $this->assertCount(2, $secondPage->viewData('students')->items());
    }

    public function test_filters_are_applied_on_the_server(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $infantil = GroupType::factory()->create(['name' => 'Infantil']);
        $juvenil = GroupType::factory()->create(['name' => 'Juvenil Intermedio']);

        $centroGroup = Group::factory()->for($centro)->for($infantil, 'groupType')->create();
        $norteGroup = Group::factory()->for($norte)->for($juvenil, 'groupType')->create();

        Student::factory()->forGroup($centroGroup)->create(['name' => 'Ana Centro']);
        Student::factory()->forGroup($norteGroup)->create(['name' => 'Beto Norte']);
        Student::factory()->retired()->forGroup($norteGroup)->create(['name' => 'Carla Retirada']);

        $this->get('/students?search=Ana')
            ->assertOk()
            ->assertSee('Ana Centro')
            ->assertDontSee('Beto Norte');

        $this->get('/students?status=retired')
            ->assertOk()
            ->assertSee('Carla Retirada')
            ->assertDontSee('Ana Centro');

        $this->get('/students?branch_id='.$centro->id)
            ->assertOk()
            ->assertSee('Ana Centro')
            ->assertDontSee('Beto Norte');

        $this->get('/students?group_type_id='.$juvenil->id)
            ->assertOk()
            ->assertSee('Beto Norte')
            ->assertDontSee('Ana Centro');
    }

    public function test_pagination_links_keep_the_filters(): void
    {
        foreach (range(1, 12) as $i) {
            Student::factory()->create(['name' => sprintf('Bailarín %02d', $i)]);
        }

        $response = $this->get('/students?status=active&search=Bailarín');

        $response->assertOk();

        $nextPageUrl = $response->viewData('students')->nextPageUrl();

        $this->assertStringContainsString('status=active', $nextPageUrl);
        $this->assertStringContainsString('search=Bailar', $nextPageUrl);
    }
}
