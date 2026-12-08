@extends('layouts.app')

@section('title', 'Asistencia · BAFOLDANZ Digital')

@section('content')
    @php
        $selectedDate = $filters['date'] ?? now()->toDateString();
        $hasFilters = filled($filters['group_id'] ?? null);
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Operación</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Asistencia</h1>
        </div>
    </div>

    <form method="GET" action="{{ route('attendance.index') }}"
        class="rounded-3xl border border-border bg-surface p-4 md:p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm font-semibold text-white">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">calendar_month</span>
                <span>Pase de lista</span>
            </div>
            @if ($hasFilters)
                <a href="{{ route('attendance.index', ['date' => $selectedDate]) }}"
                    class="text-xs font-bold text-muted transition-colors hover:text-white">Limpiar filtro</a>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12">
            <div class="xl:col-span-3">
                <label for="date"
                    class="mb-1.5 block font-sans text-[11px] font-bold uppercase tracking-wider text-muted">Fecha</label>
                <input id="date" name="date" type="date" value="{{ $selectedDate }}"
                    class="field-focus-border h-12 w-full rounded-xl border border-border bg-input px-4 font-body text-base text-text">
            </div>

            <div class="xl:col-span-6">
                <label for="group_id"
                    class="mb-1.5 block font-sans text-[11px] font-bold uppercase tracking-wider text-muted">Grupo</label>
                <div class="relative">
                    <select id="group_id" name="group_id"
                        class="field-focus-border h-12 w-full appearance-none rounded-xl border border-border bg-input px-4 pr-10 font-body text-sm text-text">
                        <option value="">Todos los grupos</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}" @selected((string) ($filters['group_id'] ?? '') === (string) $group->id)>
                                {{ $group->branch?->name }} · {{ $group->groupType?->name }} ·
                                {{ $group->hour_start }}–{{ $group->hour_end }}
                            </option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" aria-hidden="true">expand_more</span>
                </div>
            </div>

            <div class="flex sm:col-span-2 xl:col-span-3 xl:items-end">
                <button type="submit" class="btn-primary h-12 min-h-12 w-full px-4 text-sm">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">search</span>
                    <span>Ver día</span>
                </button>
            </div>
        </div>
    </form>

    <section class="overflow-hidden rounded-3xl border border-border bg-surface">
        <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-4 md:px-5">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Lista del día</h2>
                <p class="text-xs text-muted">
                    {{ \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('l j \d\e F Y') }}
                </p>
            </div>
            <span class="shrink-0 rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                {{ $students->total() }} {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 md:p-5 xl:grid-cols-3">
            @forelse ($students as $student)
                @php
                    $ticket = $student->ticket;
                    $marks = $ticket?->attendances ?? collect();
                    $mark = $marks->firstWhere('record_kind', 'session');
                    $pending = (int) ($student->pending_justifications_count ?? 0);
                    $balance = $ticket?->credits_balance ?? 0;
                    $available = max(0, $balance - $pending);
                    $group = $student->registration?->group;

                    $markClass = match ($mark?->attendance_type_code) {
                        'P' => 'pill-ok',
                        'F' => 'pill-danger',
                        default => 'rounded-full border border-border bg-surface-alt px-2 py-0.5 text-[11px] font-bold text-muted',
                    };
                @endphp
                <article class="flex flex-col rounded-2xl border border-border bg-surface-alt p-4 transition-colors hover:border-primary/60">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-sans text-[15px] font-bold text-white">{{ $student->name }}</p>
                            <p class="mt-1 truncate text-xs text-muted">
                                @if ($group)
                                    {{ $group->groupType?->name }} · {{ $group->branch?->name }}
                                @else
                                    Sin grupo asignado
                                @endif
                            </p>
                        </div>
                        @if ($mark)
                            <span class="{{ $markClass }} shrink-0">
                                {{ $mark->attendanceType?->name ?? $mark->attendance_type_code }}
                            </span>
                        @else
                            <span class="shrink-0 rounded-full border border-dashed border-border px-2 py-0.5 text-[11px] font-bold text-muted">
                                Sin marca
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t border-border/70 pt-4 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-bold text-white">
                            <span class="material-symbols-outlined icon-sm text-secondary" aria-hidden="true">confirmation_number</span>
                            {{ $balance }} {{ $balance === 1 ? 'clase' : 'clases' }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-muted">
                            <span class="material-symbols-outlined icon-sm text-muted/80" aria-hidden="true">event_available</span>
                            {{ $available }} {{ $available === 1 ? 'disponible' : 'disponibles' }}
                        </span>
                    </div>

                    @if ($pending > 0)
                        <p class="mt-3 inline-flex items-center gap-1.5 rounded-xl border border-border/70 bg-surface px-3 py-2 text-[11px] text-muted">
                            <span class="material-symbols-outlined icon-sm text-secondary" aria-hidden="true">pending_actions</span>
                            {{ $pending }} {{ $pending === 1 ? 'justificación pendiente' : 'justificaciones pendientes' }}
                        </p>
                    @endif
                </article>
            @empty
                <div class="empty-state col-span-full p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60" aria-hidden="true">event_busy</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin bailarines</h3>
                    <p class="text-sm text-muted">No hay bailarines activos para la fecha y el grupo seleccionados.</p>
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-5">
                <span class="text-xs text-muted">{{ $students->firstItem() }}–{{ $students->lastItem() }} de
                    {{ $students->total() }}</span>
                <div class="flex items-center justify-between gap-3 sm:justify-end">
                    @if ($students->onFirstPage())
                        <span class="text-xs text-muted">Anterior</span>
                    @else
                        <a href="{{ $students->previousPageUrl() }}"
                            class="text-xs font-bold text-primary hover:text-primary-hover">Anterior</a>
                    @endif
                    <span class="text-xs text-muted">Página {{ $students->currentPage() }} de
                        {{ $students->lastPage() }}</span>
                    @if ($students->hasMorePages())
                        <a href="{{ $students->nextPageUrl() }}"
                            class="text-xs font-bold text-primary hover:text-primary-hover">Siguiente</a>
                    @else
                        <span class="text-xs text-muted">Siguiente</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
