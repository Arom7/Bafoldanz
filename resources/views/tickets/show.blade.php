@extends('layouts.app')

@section('title', 'Ticket · BAFOLDANZ Digital')

@section('content')
    @php
        $student = $ticket->student;
        $group = $student?->registration?->group;

        $initials = \Illuminate\Support\Str::upper(
            str($student?->name ?? '')
                ->squish()
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn (string $word): string => mb_substr($word, 0, 1))
                ->implode('')
        );

        $makeupLabels = [
            'pending' => 'Pendiente',
            'completed' => 'Repuesta',
            'expired' => 'Vencida',
            'cancelled' => 'Cancelada',
        ];

        $makeupClasses = [
            'pending' => 'rounded-full border border-secondary/40 bg-secondary/10 px-2 py-0.5 text-[11px] font-bold text-secondary',
            'completed' => 'pill-ok',
            'expired' => 'pill-danger',
            'cancelled' => 'rounded-full border border-border bg-surface-alt px-2 py-0.5 text-[11px] font-bold text-muted',
        ];

        $markTones = [
            'P' => 'bg-tertiary/10 text-tertiary',
            'R' => 'bg-tertiary/10 text-tertiary',
            'F' => 'bg-danger/10 text-danger',
            'J' => 'bg-secondary/10 text-secondary',
            'H' => 'bg-warning/10 text-warning',
            'S' => 'bg-surface text-muted',
        ];

        $markIcons = [
            'P' => 'check_circle',
            'R' => 'sync',
            'F' => 'block',
            'J' => 'edit_calendar',
            'H' => 'celebration',
            'S' => 'pause_circle',
        ];
    @endphp

    <a href="{{ route('attendance.index', $returnContext) }}"
        class="inline-flex w-fit items-center gap-1.5 rounded-lg py-1.5 text-xs font-bold text-muted transition-colors hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 focus-visible:ring-offset-bg">
        <span class="material-symbols-outlined icon-sm" aria-hidden="true">arrow_back</span>
        <span>Volver a Asistencia</span>
    </a>

    <div class="flex flex-col gap-1">
        <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Control de alumno</p>
        <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">
            Ticket Digital de Clases
        </h1>
    </div>

    <section
        class="flex items-center gap-3.5 rounded-2xl border border-border bg-surface p-4 transition-colors hover:border-primary/40">
        <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary to-primary/60 font-sans text-sm font-bold tracking-wide text-white shadow-[0_4px_16px_rgba(255,29,104,0.45)]"
            aria-hidden="true">
            {{ $initials !== '' ? $initials : '—' }}
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <div class="flex items-center justify-between gap-2">
                <span class="truncate font-sans text-[16px] font-bold text-white">
                    {{ $student?->name ?? 'Sin alumno' }}
                </span>
                @if ($student?->active)
                    <span class="pill-ok shrink-0">Activo</span>
                @else
                    <span class="pill-danger shrink-0">Retirado</span>
                @endif
            </div>
            <span class="text-[13px] leading-snug text-muted">
                @if ($group)
                    {{ $group->groupType?->name }} · {{ $group->branch?->name }} ·
                    {{ $group->hour_start }}–{{ $group->hour_end }}
                @else
                    Sin grupo asignado
                @endif
            </span>
        </div>
    </section>

    <section
        class="relative overflow-hidden rounded-2xl border border-primary/30 bg-surface p-5 shadow-[0_0_18px_rgba(255,29,104,0.18)]">
        <div class="pointer-events-none absolute -top-16 -right-16 h-44 w-44 rounded-full bg-primary/15 blur-3xl"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 -left-16 h-44 w-44 rounded-full bg-tertiary/10 blur-3xl"
            aria-hidden="true"></div>

        <div class="relative z-10 flex items-start justify-between gap-3">
            <div class="flex flex-col gap-0.5">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">Saldo de clases
                    habilitadas</span>
                <div class="mt-1 flex items-baseline gap-2.5">
                    <span class="font-sans text-[42px] font-extrabold leading-none tracking-tight text-white">
                        {{ $ticket->credits_balance }}
                    </span>
                    <span class="text-[13px] text-muted">
                        {{ $ticket->credits_balance === 1 ? 'clase en el ticket' : 'clases en el ticket' }}
                    </span>
                </div>
            </div>
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-secondary/30 bg-surface-alt text-secondary">
                <span class="material-symbols-outlined text-[24px]" style="font-variation-settings: 'FILL' 1;"
                    aria-hidden="true">confirmation_number</span>
            </div>
        </div>

        @include('tickets.partials._class-grid', ['ticket' => $ticket])
    </section>

    <section class="flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3 px-0.5">
            <h2 class="font-sans text-base font-bold text-white">Historial de asistencias</h2>
            <span class="shrink-0 rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                {{ $ticket->attendances->count() }}
                {{ $ticket->attendances->count() === 1 ? 'marca' : 'marcas' }}
            </span>
        </div>

        <ul class="flex flex-col gap-2.5">
            @forelse ($ticket->attendances as $mark)
                @php
                    $cost = max(0, -($mark->attendanceType?->credit_delta ?? 0));
                    $isFollowup = $mark->record_kind === 'followup';
                    $code = $mark->attendance_type_code;
                    $makeupStatus = $mark->makeup_status;
                    $tone = $markTones[$code] ?? 'bg-surface text-muted';
                    $icon = $markIcons[$code] ?? 'info';
                @endphp

                <li class="flex items-center justify-between gap-3 rounded-xl border border-border/70 bg-surface-alt px-4 py-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $icon }}</span>
                        </div>
                        <div class="flex min-w-0 flex-col">
                            <span class="truncate text-[13px] font-medium text-white">
                                {{ $mark->attendanceType?->name ?? $code }}
                            </span>
                            <span class="text-[11px] text-muted">
                                {{ $mark->date->format('d/m/Y') }}
                                @if ($group?->groupType?->name)
                                    · {{ $group->groupType->name }}
                                @endif
                                · {{ $isFollowup ? 'Seguimiento' : 'Clase' }}
                            </span>
                            @if ($mark->resolvedMakeup)
                                <span class="mt-1 inline-flex items-center gap-1 text-[11px] text-muted">
                                    <span class="material-symbols-outlined text-[13px] text-tertiary"
                                        aria-hidden="true">published_with_changes</span>
                                    {{ $isFollowup ? 'Cierra' : 'Repone' }} la falta del {{ $mark->resolvedMakeup->date->format('d/m/Y') }}
                                </span>
                            @endif
                            @if ($code === 'J' && $mark->expired_at)
                                <span class="mt-1 text-[11px] text-muted">Vence
                                    {{ $mark->expired_at->format('d/m/Y') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1">
                        @if ($code === 'J')
                            <span class="{{ $makeupClasses[$makeupStatus] ?? $makeupClasses['cancelled'] }}">
                                {{ $makeupLabels[$makeupStatus] ?? 'Sin estado' }}
                            </span>
                        @elseif ($cost > 0)
                            <span class="font-sans text-[13px] font-bold text-primary">
                                −{{ $cost }} {{ $cost === 1 ? 'clase' : 'clases' }}
                            </span>
                        @else
                            <span class="text-[11px] font-bold text-muted">Sin consumo</span>
                        @endif
                    </div>
                </li>
            @empty
                <li class="empty-state p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60"
                        aria-hidden="true">history_toggle_off</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin marcas</h3>
                    <p class="text-sm text-muted">Este ticket todavía no tiene asistencias registradas.</p>
                </li>
            @endforelse
        </ul>
    </section>
@endsection
