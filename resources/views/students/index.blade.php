@extends('layouts.app')

@section('title', 'Bailarines · BAFOLDANZ Digital')

@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-sans text-[11px] font-700 uppercase tracking-[0.16em] text-primary">Gestión</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Bailarines</h1>
        </div>
        <a href="{{ route('students.create') }}" class="btn-primary w-full sm:w-auto">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">person_add</span>
            <span>Registrar bailarín</span>
        </a>
    </div>

    <form method="GET" action="{{ route('students.index') }}"
        class="rounded-3xl border border-border bg-surface p-4 md:p-5">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm font-600 text-white">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">tune</span>
                <span>Filtros</span>
            </div>
            @if (collect($filters)->filter(fn($value) => filled($value))->isNotEmpty())
                <a href="{{ route('students.index') }}"
                    class="text-xs font-700 text-muted transition-colors hover:text-white">Limpiar todo</a>
            @endif
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-12">
            <div class="sm:col-span-2 xl:col-span-4">
                <label for="search" class="sr-only">Buscar bailarín</label>
                <div class="relative">
                    <span
                        class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted"
                        aria-hidden="true">search</span>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                        placeholder="Buscar por nombre"
                        class="field-focus-border h-12 w-full rounded-xl border border-border bg-input pl-11 pr-4 font-body text-base text-text placeholder:text-muted/70">
                </div>
            </div>

            <div class="xl:col-span-2">
                <label for="status"
                    class="mb-1.5 block font-sans text-[11px] font-700 uppercase tracking-wider text-muted">Estado</label>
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

            <div class="xl:col-span-3">
                <label for="branch_id"
                    class="mb-1.5 block font-sans text-[11px] font-700 uppercase tracking-wider text-muted">Sucursal</label>
                <div class="relative">
                    <select id="branch_id" name="branch_id"
                        class="field-focus-border h-12 w-full appearance-none rounded-xl border border-border bg-input px-4 pr-10 font-body text-sm text-text">
                        <option value="">Todas</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" aria-hidden="true">expand_more</span>
                </div>
            </div>

            <div class="xl:col-span-2">
                <label for="group_type_id"
                    class="mb-1.5 block font-sans text-[11px] font-700 uppercase tracking-wider text-muted">Tipo</label>
                <div class="relative">
                    <select id="group_type_id" name="group_type_id"
                        class="field-focus-border h-12 w-full appearance-none rounded-xl border border-border bg-input px-4 pr-10 font-body text-sm text-text">
                        <option value="">Todos</option>
                        @foreach ($groupTypes as $groupType)
                            <option value="{{ $groupType->id }}" @selected((string) ($filters['group_type_id'] ?? '') === (string) $groupType->id)>{{ $groupType->name }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" aria-hidden="true">expand_more</span>
                </div>
            </div>

            <div class="flex gap-2 sm:col-span-2 xl:col-span-1 xl:flex-col">
                <button type="submit" class="btn-primary h-12 min-h-12 w-full px-4 text-sm">Aplicar</button>
            </div>
        </div>
    </form>

    <section class="overflow-hidden rounded-3xl border border-border bg-surface">
        <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-4 md:px-5">
            <div>
                <h2 class="font-sans text-base font-bold text-white">Listado</h2>
                <p class="text-xs text-muted">Toca una acción para editar o cambiar el estado.</p>
            </div>
            <span class="shrink-0 rounded-full border border-border bg-surface-alt px-3 py-1 text-xs font-700 text-muted">
                {{ $students->total() }} {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 md:p-5 xl:grid-cols-3">
            @forelse ($students as $student)
                @php
                    $group = $student->registration?->group;
                @endphp
                <article
                    class="flex flex-col rounded-2xl border border-border bg-surface-alt p-4 transition-colors hover:border-primary/60">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-sans text-[15px] font-700 text-white">{{ $student->name }}</p>
                            <p class="mt-1 truncate text-xs text-muted">
                                @if ($group)
                                    {{ $group->groupType?->name }} · {{ $group->branch?->name }}
                                @else
                                    Sin grupo asignado
                                @endif
                            </p>
                        </div>
                        <span
                            class="pill-{{ $student->active ? 'ok' : 'danger' }} shrink-0">{{ $student->active ? 'Activo' : 'Retirado' }}</span>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-xs text-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined icon-sm text-muted/80" aria-hidden="true">schedule</span>
                            @if ($group)
                                {{ substr($group->hour_start, 0, 5) }}–{{ substr($group->hour_end, 0, 5) }}
                            @else
                                Sin horario
                            @endif
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-700 text-white">
                            <span class="material-symbols-outlined icon-sm text-secondary"
                                aria-hidden="true">payments</span>
                            Bs. {{ $student->fee }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-border/70 pt-4">
                        <a href="{{ route('students.edit', $student) }}"
                            class="action-btn action-btn-edit"
                            aria-label="Editar a {{ $student->name }}">
                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            <span>Editar</span>
                        </a>
                        @if ($student->active)
                            <form method="POST" action="{{ route('students.toggle', $student) }}" data-retire-form
                                data-student-name="{{ $student->name }}" class="m-0 w-full">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="retire">
                                <button type="submit"
                                    class="action-btn action-btn-danger"
                                    aria-label="Retirar a {{ $student->name }}">
                                    <span class="material-symbols-outlined" aria-hidden="true">person_remove</span>
                                    <span>Retirar</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('students.reactivate', $student) }}"
                                class="action-btn action-btn-success"
                                aria-label="Reactivar a {{ $student->name }}">
                                <span class="material-symbols-outlined" aria-hidden="true">person_check</span>
                                <span>Reactivar</span>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state col-span-full p-8">
                    <span class="material-symbols-outlined mb-3 text-4xl text-muted/60"
                        aria-hidden="true">group_off</span>
                    <h3 class="mb-2 font-sans text-base font-700 text-white">Sin bailarines</h3>
                    <p class="text-sm text-muted">No hay bailarines para los filtros seleccionados.</p>
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div
                class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-5">
                <span class="text-xs text-muted">{{ $students->firstItem() }}–{{ $students->lastItem() }} de
                    {{ $students->total() }}</span>
                <div class="flex items-center justify-between gap-3 sm:justify-end">
                    @if ($students->onFirstPage())
                        <span class="text-xs text-muted">Anterior</span>
                    @else
                        <a href="{{ $students->previousPageUrl() }}"
                            class="text-xs font-700 text-primary hover:text-primary-hover">Anterior</a>
                    @endif
                    <span class="text-xs text-muted">Página {{ $students->currentPage() }} de
                        {{ $students->lastPage() }}</span>
                    @if ($students->hasMorePages())
                        <a href="{{ $students->nextPageUrl() }}"
                            class="text-xs font-700 text-primary hover:text-primary-hover">Siguiente</a>
                    @else
                        <span class="text-xs text-muted">Siguiente</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
