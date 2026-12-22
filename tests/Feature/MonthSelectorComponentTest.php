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

    public function test_form_mode_renders_required_select_with_label_and_helper_without_filter_attributes(): void
    {
        $this->blade(
            '<x-ui.month-selector id="month" name="month" label="Mes que se cobra" value="2026-11" :months-back="2" :filter="false" required helper="Mes actual o anteriores." :show-errors="true" />',
        )
            ->assertSee('Mes que se cobra')
            ->assertSee('Mes actual o anteriores.')
            ->assertSeeHtml('id="month"')
            ->assertSeeHtml('name="month"')
            ->assertSeeHtml('required')
            ->assertSeeHtml('value="2026-11" selected')
            ->assertDontSeeHtml('data-filter-input')
            ->assertDontSeeHtml('data-filter-auto-submit')
            ->assertDontSeeHtml('data-filter-reset');
    }

    public function test_form_mode_shows_the_validation_error_and_marks_the_select_invalid(): void
    {
        $this->withViewErrors(['month' => ['Indica el mes que se está cobrando.']])
            ->blade(
                '<x-ui.month-selector id="month" name="month" label="Mes que se cobra" :filter="false" required :show-errors="true" />',
            )
            ->assertSee('Indica el mes que se está cobrando.')
            ->assertSeeHtml('aria-invalid="true"')
            ->assertSeeHtml('aria-describedby="month-error"')
            ->assertSeeHtml('id="month-error"');
    }
}
