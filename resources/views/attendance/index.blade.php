@extends('layouts.app')

@section('title', 'Asistencia · BAFOLDANZ Digital')

@section('content')
    @php
        $selectedDate = $filters['date'] ?? now()->toDateString();
        $dateLabel =
            ($selectedDate === now()->toDateString() ? 'Hoy · ' : '') .
            \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('j \d\e F');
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

    <x-filters.panel :action="route('attendance.index')" :branches="$branches" :groups="$groups" :filters="$filters" :total="$students->total()"
        id-prefix="attendance" search-placeholder="Buscar bailarín por nombre..."
        group-empty-message="No hay grupos activos para la sede seleccionada.">
        <div class="mx-auto w-full max-w-56 sm:mx-0">
            <label for="attendance-date" class="sr-only">Fecha del pase de lista</label>
            <input id="attendance-date" name="date" type="date" value="{{ $selectedDate }}" data-filter-input="date"
                data-filter-auto-submit data-filter-reset="keep"
                class="field-focus-border h-12 w-full rounded-xl border border-border bg-input px-4
               text-center font-body text-sm text-text scheme-dark
               transition-colors hover:border-primary">
        </div>
    </x-filters.panel>

    <section class="flex flex-col gap-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Lista del día</h2>
                <p class="text-xs text-muted">
                    {{ \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('l j \d\e F Y') }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <button type="button" data-filter-clear-target="attendance-filters" hidden
                    class="rounded text-xs font-bold text-muted transition-colors hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">
                    Limpiar filtros
                </button>
                <span class="rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                    {{ $students->total() }} {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @forelse ($students as $student)
                @include('attendance.partials._student-card', [
                    'student' => $student,
                    'filters' => $filters,
                ])
            @empty
                <div class="empty-state col-span-full p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60" aria-hidden="true">event_busy</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin bailarines</h3>
                    <p class="text-sm text-muted">No hay bailarines activos para la fecha, la sede y el grupo seleccionados.
                    </p>
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div
                class="flex flex-col gap-3 border-t border-border px-1 py-4 text-sm sm:flex-row sm:items-center sm:justify-between">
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
