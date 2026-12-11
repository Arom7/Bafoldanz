@extends('layouts.app')

@section('title', 'Ticket · BAFOLDANZ Digital')

@section('content')
    @php
        $student = $ticket->student;
        $group = $student?->registration?->group;
        $pending = (int) ($ticket->pending_justifications_count ?? 0);
        $available = max(0, $ticket->credits_balance - $pending);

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
    @endphp

    <a href="{{ route('tickets.index') }}"
        class="inline-flex w-fit items-center gap-1.5 text-xs font-bold text-muted transition-colors hover:text-white">
        <span class="material-symbols-outlined icon-sm" aria-hidden="true">arrow_back</span>
        <span>Tickets</span>
    </a>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Ticket</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">
                {{ $student?->name ?? 'Sin alumno' }}
            </h1>
            <p class="mt-1 text-sm text-muted">
                @if ($group)
                    {{ $group->groupType?->name }} · {{ $group->branch?->name }} ·
                    {{ $group->hour_start }}–{{ $group->hour_end }}
                @else
                    Sin grupo asignado
                @endif
            </p>
        </div>
        @if ($student?->active)
            <span class="pill-ok w-fit">Activo</span>
        @else
            <span class="pill-danger w-fit">Retirado</span>
        @endif
    </div>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Saldo</p>
            <p class="mt-2 font-sans text-2xl font-bold text-white">{{ $ticket->credits_balance }}</p>
            <p class="text-xs text-muted">{{ $ticket->credits_balance === 1 ? 'clase en el ticket' : 'clases en el ticket' }}</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Disponibles</p>
            <p class="mt-2 font-sans text-2xl font-bold text-white">{{ $available }}</p>
            <p class="text-xs text-muted">saldo menos justificaciones pendientes</p>
        </div>
        <div class="rounded-2xl border border-border bg-surface p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Justificaciones</p>
            <p class="mt-2 font-sans text-2xl font-bold text-white">{{ $pending }}</p>
            <p class="text-xs text-muted">{{ $pending === 1 ? 'reserva pendiente' : 'reservas pendientes' }}</p>
        </div>
    </section>

    <section class="overflow-hidden rounded-3xl border border-border bg-surface">
        <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-4 md:px-5">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Historial de marcas</h2>
                <p class="text-xs text-muted">Marcas de clase y seguimientos del ticket.</p>
            </div>
            <span class="shrink-0 rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                {{ $ticket->attendances->count() }} {{ $ticket->attendances->count() === 1 ? 'marca' : 'marcas' }}
            </span>
        </div>

        <ul class="divide-y divide-border/70">
            @forelse ($ticket->attendances as $mark)
                @php
                    $cost = max(0, -($mark->attendanceType?->credit_delta ?? 0));
                    $isFollowup = $mark->record_kind === 'followup';
                    $makeupStatus = $mark->makeup_status;
                @endphp
                <li class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:px-5">
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-border bg-surface-alt font-sans text-sm font-bold text-white">
                            {{ $mark->attendance_type_code }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-sans text-sm font-bold text-white">
                                {{ $mark->attendanceType?->name ?? $mark->attendance_type_code }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $mark->date->translatedFormat('l j \d\e F Y') }}
                                · {{ $isFollowup ? 'Seguimiento' : 'Clase' }}
                            </p>
                            @if ($mark->resolvedMakeup)
                                <p class="mt-1 inline-flex items-center gap-1 text-xs text-muted">
                                    <span class="material-symbols-outlined icon-sm text-secondary" aria-hidden="true">published_with_changes</span>
                                    {{ $isFollowup ? 'Cierra' : 'Repone' }} la falta del {{ $mark->resolvedMakeup->date->format('d/m/Y') }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
                        @if ($mark->attendance_type_code === 'J')
                            <span class="{{ $makeupClasses[$makeupStatus] ?? $makeupClasses['cancelled'] }}">
                                {{ $makeupLabels[$makeupStatus] ?? 'Sin estado' }}
                            </span>
                            @if ($mark->expired_at)
                                <span class="text-[11px] text-muted">Vence {{ $mark->expired_at->format('d/m/Y') }}</span>
                            @endif
                        @elseif ($cost > 0)
                            <span class="rounded-full border border-border bg-surface-alt px-2 py-0.5 text-[11px] font-bold text-muted">
                                −{{ $cost }} {{ $cost === 1 ? 'clase' : 'clases' }}
                            </span>
                        @else
                            <span class="rounded-full border border-border bg-surface-alt px-2 py-0.5 text-[11px] font-bold text-muted">
                                Sin consumo
                            </span>
                        @endif
                    </div>
                </li>
            @empty
                <li class="empty-state p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60" aria-hidden="true">history_toggle_off</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin marcas</h3>
                    <p class="text-sm text-muted">Este ticket todavía no tiene asistencias registradas.</p>
                </li>
            @endforelse
        </ul>
    </section>
@endsection
