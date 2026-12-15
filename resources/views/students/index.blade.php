@extends('layouts.app')

@section('title', 'Bailarines · BAFOLDANZ Digital')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-start gap-3">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-primary/30 bg-primary/10 text-primary">
                <span class="material-symbols-outlined icon-md" aria-hidden="true">groups</span>
            </span>
            <div>
                <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Gestión</p>
                <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Bailarines</h1>
                <p class="mt-1 text-xs text-muted">Inscripciones, mensualidades y estado de los bailarines.</p>
            </div>
        </div>
        <a href="{{ route('students.create') }}" class="btn-primary w-full sm:w-auto">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">person_add</span>
            <span>Registrar bailarín</span>
        </a>
    </div>

    <x-filters.panel :action="route('students.index')" :branches="$branches" :groups="$groups" :filters="$filters"
        :total="$students->total()" :show-total="false" id-prefix="students"
        :status-options="['' => 'Todos', 'active' => 'Activos', 'retired' => 'Retirados']" />

    <section class="overflow-hidden rounded-3xl border border-border bg-surface">
        <div
            class="flex flex-col gap-3 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:px-5">
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-tertiary/25 bg-tertiary/10 text-tertiary">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">groups</span>
                </span>
                <div class="min-w-0">
                    <h2 class="font-sans text-base font-bold text-white">Listado</h2>
                    <p class="truncate text-xs text-muted">Toca una acción para editar o cambiar el estado.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <button type="button" data-filter-clear-target="students-filters" hidden
                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-xs font-bold text-muted transition-colors hover:border-tertiary/40 hover:text-tertiary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">filter_alt_off</span>
                    Limpiar filtros
                </button>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-tertiary/25 bg-tertiary/10 px-3 py-1.5 text-xs font-bold text-tertiary">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">group</span>
                    {{ $students->total() }} {{ $students->total() === 1 ? 'bailarín' : 'bailarines' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-2 md:p-5 xl:grid-cols-3">
            @forelse ($students as $student)
                @php
                    $group = $student->registration?->group;
                    $initials = \Illuminate\Support\Str::upper(
                        str($student->name)
                            ->squish()
                            ->explode(' ')
                            ->take(2)
                            ->map(fn (string $word): string => mb_substr($word, 0, 1))
                            ->implode('')
                    );
                @endphp
                <article
                    class="flex flex-col rounded-2xl border border-border bg-surface-alt p-4 transition-colors hover:border-tertiary/40">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border font-sans text-sm font-bold tracking-wide {{ $student->active ? 'border-tertiary/40 bg-tertiary/10 text-tertiary' : 'border-border bg-surface text-muted' }}">
                                {{ $initials !== '' ? $initials : '—' }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-sans text-[15px] font-bold text-white">{{ $student->name }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($group)
                                        <span class="chip max-w-full">
                                            <span class="material-symbols-outlined" aria-hidden="true">diversity_3</span>
                                            <span class="min-w-0 truncate">{{ $group->groupType?->name }}</span>
                                        </span>
                                        <span class="chip max-w-full border-violet/30 bg-violet/10 text-violet">
                                            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                                            <span class="min-w-0 truncate">{{ $group->branch?->name }}</span>
                                        </span>
                                    @else
                                        <span class="chip">Sin grupo asignado</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span
                            class="pill-{{ $student->active ? 'ok' : 'danger' }} inline-flex shrink-0 items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                            {{ $student->active ? 'Activo' : 'Retirado' }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-border/70 bg-surface/50 px-3 py-2.5">
                        <div class="min-w-0">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-muted">Horario</dt>
                            <dd class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-white">
                                <span class="material-symbols-outlined text-[16px] text-tertiary"
                                    aria-hidden="true">schedule</span>
                                <span class="truncate">
                                    @if ($group)
                                        {{ $group->hour_start }}–{{ $group->hour_end }}
                                    @else
                                        Sin horario
                                    @endif
                                </span>
                            </dd>
                        </div>
                        <div class="min-w-0 text-right">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-muted">Mensualidad</dt>
                            <dd class="mt-1 flex items-center justify-end gap-1.5 text-xs font-bold text-secondary">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">payments</span>
                                Bs. {{ $student->fee }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-border/70 pt-4">
                        <a href="{{ route('students.edit', $student) }}" class="action-btn action-btn-edit"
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
                                <button type="submit" class="action-btn action-btn-danger"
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
                <div class="empty-state col-span-full flex flex-col items-center p-8">
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-full border border-border bg-surface text-muted/70">
                        <span class="material-symbols-outlined text-3xl" aria-hidden="true">search_off</span>
                    </span>
                    <h3 class="mt-4 mb-2 font-sans text-base font-bold text-white">Sin bailarines</h3>
                    <p class="max-w-sm text-sm text-muted">No hay bailarines para los filtros seleccionados. Prueba
                        limpiando los filtros o registra uno nuevo.</p>
                    <a href="{{ route('students.create') }}" class="btn-secondary mt-4">
                        <span class="material-symbols-outlined icon-sm" aria-hidden="true">person_add</span>
                        <span>Registrar bailarín</span>
                    </a>
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div
                class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-5">
                <span class="text-xs text-muted">{{ $students->firstItem() }}–{{ $students->lastItem() }} de
                    {{ $students->total() }}</span>
                <div class="flex flex-wrap items-center justify-between gap-2 sm:justify-end">
                    @if ($students->onFirstPage())
                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-border/60 px-3 py-1.5 text-xs font-bold text-muted/50">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_left</span>
                            Anterior
                        </span>
                    @else
                        <a href="{{ $students->previousPageUrl() }}"
                            class="inline-flex items-center gap-1 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-xs font-bold text-white transition-colors hover:border-tertiary/40 hover:text-tertiary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_left</span>
                            Anterior
                        </a>
                    @endif

                    <span
                        class="rounded-full border border-tertiary/25 bg-tertiary/10 px-3 py-1.5 text-xs font-bold text-tertiary">
                        Página {{ $students->currentPage() }} de {{ $students->lastPage() }}
                    </span>

                    @if ($students->hasMorePages())
                        <a href="{{ $students->nextPageUrl() }}"
                            class="inline-flex items-center gap-1 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-xs font-bold text-white transition-colors hover:border-tertiary/40 hover:text-tertiary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus">
                            Siguiente
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
                        </a>
                    @else
                        <span
                            class="inline-flex items-center gap-1 rounded-full border border-border/60 px-3 py-1.5 text-xs font-bold text-muted/50">
                            Siguiente
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chevron_right</span>
                        </span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
