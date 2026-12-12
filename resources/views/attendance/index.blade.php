@extends('layouts.app')

@section('title', 'Asistencia · BAFOLDANZ Digital')

@section('content')
    @php
        $selectedDate = $filters['date'] ?? now()->toDateString();
        $selectedBranch = $filters['branch_id'] ?? null;
        $selectedGroup = $filters['group_id'] ?? null;
        $search = $filters['search'] ?? '';
        $dateLabel = ($selectedDate === now()->toDateString() ? 'Hoy · ' : '')
            . \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('j \d\e F');
    @endphp

    <div class="flex flex-col gap-1.5">
        <div class="flex items-center justify-between gap-3">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-tertiary/30 bg-tertiary/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-tertiary">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-tertiary" aria-hidden="true"></span>
                Asistencia en vivo
            </span>
            <span class="text-[13px] font-medium text-muted">{{ $dateLabel }}</span>
        </div>
        <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Control de Asistencia</h1>
    </div>

    <div class="flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por sede">
        <span class="mr-1 flex shrink-0 items-center gap-1 text-[11px] font-semibold uppercase tracking-wider text-muted">
            <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">location_on</span>
            Sede:
        </span>

        <button type="button" data-branch-filter="" aria-pressed="false"
            class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-[12px] font-semibold text-muted transition-colors hover:bg-surface aria-pressed:border-primary/60 aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-primary/30">
            <span class="hidden h-1.5 w-1.5 rounded-full bg-white group-aria-pressed:block" aria-hidden="true"></span>
            Todas
        </button>

        @foreach ($branches as $branch)
            <button type="button" data-branch-filter="{{ $branch->id }}" aria-pressed="false"
                class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-[12px] font-semibold text-muted transition-colors hover:bg-surface aria-pressed:border-primary/60 aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-primary/30">
                <span class="hidden h-1.5 w-1.5 rounded-full bg-white group-aria-pressed:block" aria-hidden="true"></span>
                {{ $branch->name }}
            </button>
        @endforeach
    </div>

    <section class="relative overflow-hidden rounded-2xl border border-violet/25 bg-surface p-4">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-primary/10 via-transparent to-tertiary/10" aria-hidden="true"></div>

        <div class="relative flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-muted">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">diversity_3</span>
                Seleccionar grupo / horario
            </div>
            <div class="flex shrink-0 items-center gap-1.5 text-xs text-muted">
                <span class="material-symbols-outlined icon-sm text-tertiary" aria-hidden="true">group</span>
                <span class="font-semibold text-white">{{ $students->total() }}</span>
                {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
            </div>
        </div>

        <div class="relative mt-3 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por grupo y horario">
            <button type="button" data-group-filter="" aria-pressed="false"
                class="group min-w-[110px] shrink-0 rounded-xl border border-border bg-surface-alt/60 p-2.5 text-left transition-colors hover:bg-surface-alt aria-pressed:border-primary/60 aria-pressed:bg-primary/15 aria-pressed:shadow-md aria-pressed:shadow-primary/10">
                <span class="block truncate font-sans text-[13px] font-bold text-white">Todos</span>
                <span class="mt-1 flex items-center gap-1 text-[11px] text-muted group-aria-pressed:font-semibold group-aria-pressed:text-primary">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">groups</span>
                    Todos los grupos
                </span>
            </button>

            @forelse ($groups as $group)
                <button type="button" data-group-filter="{{ $group->id }}" data-group-branch="{{ $group->branch_id }}"
                    aria-pressed="false"
                    class="group min-w-[140px] shrink-0 rounded-xl border border-border bg-surface-alt/60 p-2.5 text-left transition-colors hover:bg-surface-alt aria-pressed:border-primary/60 aria-pressed:bg-primary/15 aria-pressed:shadow-md aria-pressed:shadow-primary/10">
                    <span class="flex items-center justify-between gap-2">
                        <span class="truncate font-sans text-[13px] font-bold text-white">{{ $group->groupType?->name }}</span>
                        <span class="hidden h-2 w-2 shrink-0 animate-pulse rounded-full bg-primary group-aria-pressed:block" aria-hidden="true"></span>
                    </span>
                    <span class="mt-1 flex items-center gap-1 truncate text-[11px] text-muted group-aria-pressed:font-semibold group-aria-pressed:text-primary">
                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">schedule</span>
                        {{ $group->hour_start }}–{{ $group->hour_end }} · {{ $group->branch?->name }}
                    </span>
                </button>
            @empty
                <p class="py-2 text-xs text-muted">No hay grupos activos para la sede seleccionada.</p>
            @endforelse
        </div>
    </section>

    <form method="GET" action="{{ route('attendance.index') }}" data-attendance-filters
        class="flex flex-col gap-2 sm:flex-row">
        <input type="hidden" name="branch_id" value="{{ $selectedBranch ?? '' }}" data-filter-input="branch">
        <input type="hidden" name="group_id" value="{{ $selectedGroup ?? '' }}" data-filter-input="group">

        <div class="relative flex-1">
            <label for="search" class="sr-only">Buscar bailarín por nombre</label>
            <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" aria-hidden="true">search</span>
            <input id="search" name="search" type="search" value="{{ $search }}" maxlength="100"
                data-filter-input="search" placeholder="Buscar bailarín por nombre..."
                class="field-focus-border h-12 w-full rounded-xl border border-border bg-input pr-4 pl-11 font-body text-sm text-text placeholder:text-muted/60">
        </div>

        <div class="sm:w-44">
            <label for="date" class="sr-only">Fecha del pase de lista</label>
            <input id="date" name="date" type="date" value="{{ $selectedDate }}" data-filter-input="date"
                class="field-focus-border h-12 w-full rounded-xl border border-border bg-input px-4 font-body text-sm text-text">
        </div>

        <button type="submit" class="btn-primary h-12 min-h-12 shrink-0 px-4 text-sm">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">search</span>
            <span>Buscar</span>
        </button>
    </form>

    <section class="flex flex-col gap-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Lista del día</h2>
                <p class="text-xs text-muted">
                    {{ \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('l j \d\e F Y') }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <button type="button" data-clear-attendance-filters hidden
                    class="text-xs font-bold text-muted transition-colors hover:text-white">
                    Limpiar filtros
                </button>
                <span class="rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                    {{ $students->total() }} {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @forelse ($students as $student)
                @include('attendance.partials._student-card', ['student' => $student, 'filters' => $filters])
            @empty
                <div class="empty-state col-span-full p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60" aria-hidden="true">event_busy</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin bailarines</h3>
                    <p class="text-sm text-muted">No hay bailarines activos para la fecha, la sede y el grupo seleccionados.</p>
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div class="flex flex-col gap-3 border-t border-border px-1 py-4 text-sm sm:flex-row sm:items-center sm:justify-between">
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
