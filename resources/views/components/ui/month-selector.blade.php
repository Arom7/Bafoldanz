@props([
    'name' => 'month',
    'id' => 'month-selector',
    'label' => 'Mes',
    'value' => null,
    'months' => null,
    'monthsBack' => 12,
    'filter' => true,
    'required' => false,
    'helper' => null,
    'showErrors' => false,
])

@php
    $timezone = config('app.timezone');
    $currentMonth = \Illuminate\Support\Carbon::now($timezone)->startOfMonth();
    $selected = old($name, $value);

    if (! is_string($selected) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selected)) {
        $selected = $currentMonth->format('Y-m');
    }

    $options = [];

    if (is_array($months) || $months instanceof \Traversable) {
        foreach ($months as $optionValue => $optionLabel) {
            $options[(string) $optionValue] = (string) $optionLabel;
        }
    } else {
        $earliest = $currentMonth->copy()->subMonths(max(0, (int) $monthsBack));
        $selectedMonth = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $selected, $timezone)->startOfMonth();

        if ($selectedMonth->lessThan($earliest)) {
            $earliest = $selectedMonth;
        }

        // Del mes actual hacia atrás: el más reciente queda primero.
        for ($month = $currentMonth->copy(); $month->greaterThanOrEqualTo($earliest); $month->subMonth()) {
            $options[$month->format('Y-m')] = $month->translatedFormat('F Y');
        }
    }

    $viewErrors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $hasError = $showErrors && $viewErrors->has($name);
@endphp

<div {{ $attributes->class('min-w-0') }}>
    <label for="{{ $id }}" class="mb-2 block font-body text-sm font-semibold text-text">
        {{ $label }}@if ($required) <span class="text-primary">*</span>@endif
    </label>
    <div class="relative min-w-0">
        <span
            class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-muted"
            aria-hidden="true">calendar_month</span>
        <select id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif
            @if ($filter) data-filter-input="month" data-filter-auto-submit data-filter-reset="keep" @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            class="field-focus-border h-12 w-full max-w-full appearance-none rounded-xl border border-border bg-input pr-10 pl-11 font-body text-base text-text">
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
        <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted"
            aria-hidden="true">expand_more</span>
    </div>
    @if ($helper)
        <p class="mt-1 text-xs text-muted">{{ $helper }}</p>
    @endif
    @if ($hasError)
        <p id="{{ $id }}-error" class="form-error">{{ $viewErrors->first($name) }}</p>
    @endif
</div>
