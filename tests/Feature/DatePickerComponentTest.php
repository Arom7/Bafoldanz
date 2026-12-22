<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DatePickerComponentTest extends TestCase
{
    use InteractsWithViews;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'America/La_Paz'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_renders_date_input_with_filter_attributes_and_today_as_max(): void
    {
        $this->blade(
            '<x-ui.date-picker id="attendance-date" name="date" value="2026-12-10" label="Fecha del pase de lista" />',
        )
            ->assertSeeHtml('id="attendance-date"')
            ->assertSeeHtml('name="date"')
            ->assertSeeHtml('value="2026-12-10"')
            ->assertSeeHtml('max="2026-12-22"')
            ->assertSeeHtml('data-date-picker')
            ->assertSeeHtml('data-date-picker-today="2026-12-22"')
            ->assertSeeHtml('data-filter-input="date"')
            ->assertSeeHtml('data-filter-auto-submit')
            ->assertSeeHtml('data-filter-reset="keep"')
            ->assertSee('Fecha del pase de lista');
    }

    public function test_invalid_value_falls_back_to_today(): void
    {
        $this->blade('<x-ui.date-picker value="no-es-fecha" />')
            ->assertSeeHtml('value="2026-12-22"')
            ->assertSeeHtml('max="2026-12-22"');
    }

    public function test_explicit_max_overrides_today(): void
    {
        $this->blade('<x-ui.date-picker value="2026-11-30" max="2026-12-15" />')
            ->assertSeeHtml('value="2026-11-30"')
            ->assertSeeHtml('max="2026-12-15"');
    }
}
