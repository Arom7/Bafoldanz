@props([
    'label',
    'value',
    'icon' => 'insights',
    'tone' => 'primary',
    'hint' => null,
])

@php
    $tones = [
        'primary' => 'border-primary/25 bg-primary/10 text-primary',
        'tertiary' => 'border-tertiary/25 bg-tertiary/10 text-tertiary',
        'warning' => 'border-warning/25 bg-warning/10 text-warning',
        'violet' => 'border-violet/25 bg-violet/10 text-violet',
        'secondary' => 'border-secondary/25 bg-secondary/10 text-secondary',
    ];

    $toneClass = $tones[$tone] ?? $tones['primary'];
@endphp

<article {{ $attributes->class('flex flex-col rounded-2xl border border-border bg-card p-4') }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[12px] font-semibold text-muted">{{ $label }}</p>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border {{ $toneClass }}">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">{{ $icon }}</span>
        </span>
    </div>
    <p class="mt-2 font-sans text-[26px] leading-none font-extrabold tracking-tight text-white tabular-nums md:text-[28px]">
        {{ $value }}
    </p>
    @if (! is_null($hint))
        <p class="mt-1.5 text-[11px] text-muted">{{ $hint }}</p>
    @endif
</article>
