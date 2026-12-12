@php
    $used = (int) ($ticket->used_credits ?? 0);
    $total = (int) ($ticket->total_credits ?? $used + $ticket->credits_balance);
    $free = (int) ($ticket->available_credits
        ?? max(0, $ticket->credits_balance - (int) ($ticket->pending_justifications_count ?? 0)));
    $reserved = max(0, (int) $ticket->credits_balance - $free);
@endphp

<div class="relative z-10 mt-5 flex flex-col gap-2.5" data-available-classes="{{ $free }}"
    data-pending-reservations="{{ $reserved }}" data-used-credits="{{ $used }}" data-total-credits="{{ $total }}">
    <div class="flex flex-wrap items-center justify-between gap-2 px-0.5">
        <span class="text-[11px] font-semibold tracking-wide text-tertiary">
            {{ $used }} {{ $used === 1 ? 'usada' : 'usadas' }} ·
            {{ $free }} {{ $free === 1 ? 'libre' : 'libres' }}
        </span>
        @if ($reserved > 0)
            <span
                class="rounded-full border border-secondary/40 bg-secondary/10 px-2 py-0.5 text-[10px] font-bold text-secondary">
                {{ $reserved }} {{ $reserved === 1 ? 'reservada' : 'reservadas' }}
            </span>
        @endif
    </div>

    @if ($total > 0)
        <ol class="grid grid-cols-6 gap-2 rounded-xl border border-border bg-bg/60 p-3.5 shadow-inner sm:grid-cols-7 lg:grid-cols-[repeat(13,minmax(0,1fr))]"
            role="list"
            aria-label="Grilla de {{ $total }} {{ $total === 1 ? 'clase' : 'clases' }}: {{ $used }} {{ $used === 1 ? 'usada' : 'usadas' }}, {{ $free }} {{ $free === 1 ? 'libre' : 'libres' }} y {{ $reserved }} {{ $reserved === 1 ? 'reservada' : 'reservadas' }}">
            @for ($slot = 1; $slot <= $used; $slot++)
                <li class="flex aspect-square items-center justify-center rounded-lg border border-primary/50 bg-primary/20 text-primary"
                    data-class-slot="used" aria-label="Clase usada {{ $slot }}">
                    <span class="material-symbols-outlined text-[19px]" aria-hidden="true">check_circle</span>
                </li>
            @endfor

            @for ($slot = $used + 1; $slot <= $used + $free; $slot++)
                <li class="flex aspect-square items-center justify-center rounded-lg border border-tertiary/40 bg-tertiary/10 font-sans text-[13px] font-semibold text-tertiary"
                    data-class-slot="free" aria-label="Clase libre {{ $slot }}">{{ $slot }}</li>
            @endfor

            @for ($slot = $used + $free + 1; $slot <= $total; $slot++)
                <li class="flex aspect-square items-center justify-center rounded-lg border border-secondary/40 bg-secondary/10 text-secondary"
                    data-class-slot="reserved" aria-label="Clase reservada {{ $slot }}">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">lock_clock</span>
                </li>
            @endfor
        </ol>
    @else
        <p class="rounded-xl border border-border bg-bg/60 px-4 py-6 text-center text-[12px] text-muted">
            Sin clases en el ticket.
        </p>
    @endif

    @if ($reserved > 0)
        <p class="text-[11px] text-muted">
            Las clases reservadas por una justificación pendiente se consumen con la reposición.
        </p>
    @endif
</div>
