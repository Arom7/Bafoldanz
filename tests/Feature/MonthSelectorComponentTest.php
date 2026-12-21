<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthSelectorComponentTest extends TestCase
{
    use InteractsWithViews;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00', 'America/La_Paz'));
        Carbon::setLocale('es');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Carbon::setLocale('en');

        parent::tearDown();
    }

    public function test_renders_current_and_previous_months_in_spanish_with_filter_attributes(): void
    {
        $this->blade('<x-ui.month-selector :months-back="2" />')
            ->assertSee('diciembre 2026')
            ->assertSee('noviembre 2026')
            ->assertSee('octubre 2026')
            ->assertSeeHtml('name="month"')
            ->assertSeeHtml('value="2026-12" selected')
            ->assertSeeHtml('data-filter-input="month"')
            ->assertSeeHtml('data-filter-auto-submit')
            ->assertSeeHtml('data-filter-reset="keep"');
    }

    public function test_accepts_an_explicit_value_and_custom_month_options(): void
    {
        $this->blade(
            '<x-ui.month-selector name="period" id="period" value="2026-11" :months="$months" />',
            ['months' => [
                '2026-12' => 'diciembre 2026',
                '2026-11' => 'noviembre 2026',
            ]],
        )
            ->assertSeeHtml('id="period"')
            ->assertSeeHtml('name="period"')
            ->assertSeeHtml('value="2026-11" selected')
            ->assertSee('noviembre 2026');
    }

    public function test_includes_a_selected_month_older_than_the_default_window(): void
    {
        $this->blade('<x-ui.month-selector value="2024-01" :months-back="2" />')
            ->assertSeeHtml('value="2024-01" selected')
            ->assertSee('enero 2024')
            ->assertSee('diciembre 2026');
    }
}
