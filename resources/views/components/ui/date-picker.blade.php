@props([
    'name' => 'date',
    'id' => 'date-picker',
    'label' => 'Fecha',
    'value' => null,
    'max' => null,
])

@php
    $today = \Illuminate\Support\Carbon::now(config('app.timezone'))->toDateString();
    $selected = old($name, $value);

    if (! is_string($selected) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected)) {
        $selected = $today;
    }

    $maxDate = $max ?? $today;
@endphp

<div {{ $attributes->class('min-w-0') }}>
    <label for="{{ $id }}" class="sr-only">{{ $label }}</label>
    <div class="relative min-w-0" data-date-picker data-date-picker-today="{{ $today }}">
        <span
            class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-muted"
            aria-hidden="true">calendar_month</span>
        <input id="{{ $id }}" name="{{ $name }}" type="date" value="{{ $selected }}" max="{{ $maxDate }}"
            data-filter-input="date" data-filter-auto-submit data-filter-reset="keep"
            class="field-focus-border h-12 w-full min-w-0 max-w-full rounded-xl border border-border bg-input pr-12 pl-11 font-body text-base text-text scheme-dark">
    </div>
</div>
