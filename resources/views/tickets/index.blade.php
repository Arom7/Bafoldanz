@extends('layouts.app')

@section('title', 'Tickets · BAFOLDANZ Digital')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Gestión</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Tickets</h1>
        </div>
    </div>

    <form method="GET" action="{{ route('tickets.index') }}"
        class="rounded-3xl border border-border bg-surface p-4 md:p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm font-semibold text-white">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">tune</span>
                <span>Filtros</span>
            </div>
            @if (collect($filters)->filter(fn($value) => filled($value))->isNotEmpty())
                <a href="{{ route('tickets.index') }}"
                    class="text-xs font-bold text-muted transition-colors hover:text-white">Limpiar todo</a>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12">
            <div class="sm:col-span-2 xl:col-span-6">
                <label for="search" class="sr-only">Buscar por bailarín</label>
                <div class="relative">
                    <span
                        class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted"
                        aria-hidden="true">search</span>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                        placeholder="Buscar por nombre del bailarín"
                        class="field-focus-border h-12 w-full rounded-xl border border-border bg-input pl-11 pr-4 font-body text-base text-text placeholder:text-muted/70">
                </div>
            </div>

            <div class="xl:col-span-3">
                <label for="status"
                    class="mb-1.5 block font-sans text-[11px] font-bold uppercase tracking-wider text-muted">Estado</label>
                <div class="relative">
                    <select id="status" name="status"
                        class="field-focus-border h-12 w-full appearance-none rounded-xl border border-border bg-input px-4 pr-10 font-body text-sm text-text">
                        <option value="">Todos</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Activos</option>
                        <option value="retired" @selected(($filters['status'] ?? '') === 'retired')>Retirados</option>
                    </select>
                    <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" aria-hidden="true">expand_more</span>
                </div>
            </div>

            <div class="flex sm:col-span-2 xl:col-span-3 xl:items-end">
                <button type="submit" class="btn-primary h-12 min-h-12 w-full px-4 text-sm">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">filter_list</span>
                    <span>Aplicar</span>
                </button>
            </div>
        </div>
    </form>

    <section class="overflow-hidden rounded-3xl border border-border bg-surface">
        <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-4 md:px-5">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Tickets</h2>
                <p class="text-xs text-muted">Saldo de clases y estado de cada bailarín.</p>
            </div>
            <span class="shrink-0 rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-bold text-muted">
                {{ $tickets->total() }} {{ $tickets->total() === 1 ? 'ticket' : 'tickets' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 md:p-5 xl:grid-cols-3">
            @forelse ($tickets as $ticket)
                @php
                    $student = $ticket->student;
                    $group = $student?->registration?->group;
                    $pending = (int) ($ticket->pending_justifications_count ?? 0);
                    $available = max(0, $ticket->credits_balance - $pending);
                @endphp
                <article class="flex flex-col rounded-2xl border border-border bg-surface-alt p-4 transition-colors hover:border-primary/60">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-sans text-[15px] font-bold text-white">{{ $student?->name ?? 'Sin alumno' }}</p>
                            <p class="mt-1 truncate text-xs text-muted">
                                @if ($group)
                                    {{ $group->groupType?->name }} · {{ $group->branch?->name }}
                                @else
                                    Sin grupo asignado
                                @endif
                            </p>
                        </div>
                        @if ($student?->active)
                            <span class="pill-ok shrink-0">Activo</span>
                        @else
                            <span class="pill-danger shrink-0">Retirado</span>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-bold text-white">
                            <span class="material-symbols-outlined icon-sm text-secondary" aria-hidden="true">confirmation_number</span>
                            {{ $ticket->credits_balance }} {{ $ticket->credits_balance === 1 ? 'clase' : 'clases' }}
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

                    <div class="mt-4 border-t border-border/70 pt-4">
                        <a href="{{ route('tickets.show', $ticket) }}" class="action-btn action-btn-edit"
                            aria-label="Ver ticket de {{ $student?->name }}">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            <span>Ver detalle</span>
                        </a>
                    </div>
                </article>
            @empty
                <div class="empty-state col-span-full p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60"
                        aria-hidden="true">confirmation_number</span>
                    <h3 class="mb-2 font-sans text-base font-bold text-white">Sin tickets</h3>
                    <p class="text-sm text-muted">No hay tickets para los filtros seleccionados.</p>
                </div>
            @endforelse
        </div>

        @if ($tickets->hasPages())
            <div
                class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-5">
                <span class="text-xs text-muted">{{ $tickets->firstItem() }}–{{ $tickets->lastItem() }} de
                    {{ $tickets->total() }}</span>
                <div class="flex items-center justify-between gap-3 sm:justify-end">
                    @if ($tickets->onFirstPage())
                        <span class="text-xs text-muted">Anterior</span>
                    @else
                        <a href="{{ $tickets->previousPageUrl() }}"
                            class="text-xs font-bold text-primary hover:text-primary-hover">Anterior</a>
                    @endif
                    <span class="text-xs text-muted">Página {{ $tickets->currentPage() }} de
                        {{ $tickets->lastPage() }}</span>
                    @if ($tickets->hasMorePages())
                        <a href="{{ $tickets->nextPageUrl() }}"
                            class="text-xs font-bold text-primary hover:text-primary-hover">Siguiente</a>
                    @else
                        <span class="text-xs text-muted">Siguiente</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
