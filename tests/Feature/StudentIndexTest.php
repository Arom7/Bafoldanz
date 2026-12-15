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

        // Las URLs antiguas con `group_type_id` se ignoran sin filtro invisible.
        $this->get('/students?group_type_id='.$juvenil->id)
            ->assertOk()
            ->assertSee('Ana Centro')
            ->assertSee('Beto Norte');
    }

    public function test_index_renders_the_shared_filters_panel(): void
    {
        $centro = Branch::factory()->centro()->create();
        $infantil = GroupType::factory()->create(['name' => 'Infantil']);
        $group = Group::factory()->for($centro)->for($infantil, 'groupType')->create();

        Student::factory()->forGroup($group)->create(['name' => 'Ana Centro']);

        $response = $this->get('/students?branch_id='.$centro->id.'&group_id='.$group->id.'&status=active&search=Ana');

        $response->assertOk()
            ->assertSee('data-filter-form', false)
            ->assertSee('data-filter-clear-target="students-filters"', false)
            ->assertSee('name="group_id" value="'.$group->id.'"', false)
            ->assertSee('name="status" value="active"', false)
            ->assertSee('type="search" value="Ana"', false)
            ->assertDontSee('name="group_type_id"', false)
            ->assertDontSee('Tipo', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/data-filter-pill="branch"\s+data-filter-value="'.$centro->id.'"\s+aria-pressed="true"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/data-filter-pill="status"\s+data-filter-value="active"\s+aria-pressed="true"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/data-filter-pill="status"\s+data-filter-value=""\s+aria-pressed="false"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/data-group-filter="'.$group->id.'"\s+data-group-branch="'.$centro->id.'"\s+aria-pressed="true"/',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/data-group-filter=""\s+aria-pressed="false"/',
            $html
        );
    }

    public function test_filters_by_group(): void
    {
        $centro = Branch::factory()->centro()->create();
        $infantil = GroupType::factory()->create(['name' => 'Infantil']);

        $group = Group::factory()->for($centro)->for($infantil, 'groupType')->create();
        $otherGroup = Group::factory()->for($centro)->for($infantil, 'groupType')->schedule('18:00', '19:00')->create();

        Student::factory()->forGroup($group)->create(['name' => 'Ana Grupo']);
        Student::factory()->forGroup($otherGroup)->create(['name' => 'Beto Otro Grupo']);

        $this->get('/students?group_id='.$group->id)
            ->assertOk()
            ->assertSee('Ana Grupo')
            ->assertDontSee('Beto Otro Grupo');
    }

    public function test_group_catalog_filters_by_branch_and_keeps_groups_with_registrations(): void
    {
        $centro = Branch::factory()->centro()->create();
        $norte = Branch::factory()->norte()->create();
        $infantil = GroupType::factory()->create(['name' => 'Infantil']);

        $centroGroup = Group::factory()->for($centro)->for($infantil, 'groupType')->create();
        $norteGroup = Group::factory()->for($norte)->for($infantil, 'groupType')->create();
        $retiredGroup = Group::factory()->inactive()->for($centro)->for($infantil, 'groupType')->schedule('18:00', '19:00')->create();
        $emptyGroup = Group::factory()->for($centro)->for($infantil, 'groupType')->schedule('19:00', '20:00')->create();

        Student::factory()->forGroup($centroGroup)->create();
        Student::factory()->forGroup($norteGroup)->create();
        Student::factory()->retired()->forGroup($retiredGroup)->create();

        $groups = $this->get('/students?branch_id='.$centro->id)
            ->assertOk()
            ->viewData('groups');

        $this->assertEqualsCanonicalizing(
            [$centroGroup->id, $retiredGroup->id],
            $groups->pluck('id')->all()
        );
        $this->assertNotContains($norteGroup->id, $groups->pluck('id'));
        $this->assertNotContains($emptyGroup->id, $groups->pluck('id'));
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
