@props([
    'action',
    'branches' => [],
    'groups' => [],
    'filters' => [],
    'total' => null,
    'idPrefix' => 'filters',
    'groupLabel' => 'Seleccionar grupo / horario',
    'groupEmptyMessage' => 'No hay grupos disponibles para la sede seleccionada.',
    'searchLabel' => 'Buscar bailarín por nombre',
    'searchPlaceholder' => 'Buscar bailarín por nombre...',
    'showTotal' => true,
    'statusLabel' => 'Estado',
    'statusOptions' => [],
])

@php
    $selectedBranch = (string) ($filters['branch_id'] ?? '');
    $selectedGroup = (string) ($filters['group_id'] ?? '');
    $selectedStatus = (string) ($filters['status'] ?? '');
    $search = $filters['search'] ?? '';
@endphp

<div {{ $attributes->class('flex flex-col gap-6') }} data-filter-root>
    <div class="flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por sede">
        <span class="mr-1 flex shrink-0 items-center gap-1 text-[11px] font-semibold uppercase tracking-wider text-muted">
            <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">location_on</span>
            Sede:
        </span>

        <button type="button" data-filter-pill="branch" data-filter-value="" aria-pressed="{{ $selectedBranch === '' ? 'true' : 'false' }}"
            class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-[12px] font-semibold text-muted transition-colors hover:bg-surface aria-pressed:border-primary/60 aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-primary/30">
            <span class="hidden h-1.5 w-1.5 rounded-full bg-white group-aria-pressed:block" aria-hidden="true"></span>
            Todas
        </button>

        @foreach ($branches as $branch)
            <button type="button" data-filter-pill="branch" data-filter-value="{{ $branch->id }}"
                aria-pressed="{{ $selectedBranch === (string) $branch->id ? 'true' : 'false' }}"
                class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-[12px] font-semibold text-muted transition-colors hover:bg-surface aria-pressed:border-primary/60 aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-primary/30">
                <span class="hidden h-1.5 w-1.5 rounded-full bg-white group-aria-pressed:block" aria-hidden="true"></span>
                {{ $branch->name }}
            </button>
        @endforeach
    </div>

    @if (! empty($statusOptions))
        <div class="flex items-center gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por estado">
            <span class="mr-1 flex shrink-0 items-center gap-1 text-[11px] font-semibold uppercase tracking-wider text-muted">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">how_to_reg</span>
                {{ $statusLabel }}:
            </span>

            @foreach ($statusOptions as $value => $label)
                <button type="button" data-filter-pill="status" data-filter-value="{{ $value }}"
                    aria-pressed="{{ $selectedStatus === (string) $value ? 'true' : 'false' }}"
                    class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-border bg-surface-alt px-3 py-1.5 text-[12px] font-semibold text-muted transition-colors hover:bg-surface aria-pressed:border-primary/60 aria-pressed:bg-primary aria-pressed:text-white aria-pressed:shadow-lg aria-pressed:shadow-primary/30">
                    <span class="hidden h-1.5 w-1.5 rounded-full bg-white group-aria-pressed:block" aria-hidden="true"></span>
                    {{ $label }}
                </button>
            @endforeach
        </div>
    @endif

    <section class="relative overflow-hidden rounded-2xl border border-violet/25 bg-surface p-4">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-primary/10 via-transparent to-tertiary/10" aria-hidden="true"></div>

        <div class="relative flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-muted">
                <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">diversity_3</span>
                {{ $groupLabel }}
            </div>
            @if ($showTotal && ! is_null($total))
                <div class="flex shrink-0 items-center gap-1.5 text-xs text-muted">
                    <span class="material-symbols-outlined icon-sm text-tertiary" aria-hidden="true">group</span>
                    <span class="font-semibold text-white">{{ $total }}</span>
                    {{ $total === 1 ? 'bailarín' : 'bailarines' }}
                </div>
            @endif
        </div>

        <div class="relative mt-3 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Filtrar por grupo y horario">
            <button type="button" data-group-filter="" aria-pressed="{{ $selectedGroup === '' ? 'true' : 'false' }}"
                class="group min-w-[110px] shrink-0 rounded-xl border border-border bg-surface-alt/60 p-2.5 text-left transition-colors hover:bg-surface-alt aria-pressed:border-primary/60 aria-pressed:bg-primary/15 aria-pressed:shadow-md aria-pressed:shadow-primary/10">
                <span class="block truncate font-sans text-[13px] font-bold text-white">Todos</span>
                <span class="mt-1 flex items-center gap-1 text-[11px] text-muted group-aria-pressed:font-semibold group-aria-pressed:text-primary">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">groups</span>
                    Todos los grupos
                </span>
            </button>

            @forelse ($groups as $group)
                <button type="button" data-group-filter="{{ $group->id }}" data-group-branch="{{ $group->branch_id }}"
                    aria-pressed="{{ $selectedGroup === (string) $group->id ? 'true' : 'false' }}"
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
                <p class="py-2 text-xs text-muted">{{ $groupEmptyMessage }}</p>
            @endforelse
        </div>
    </section>

    <form id="{{ $idPrefix }}-filters" method="GET" action="{{ $action }}" data-filter-form
        class="flex flex-col gap-2 sm:flex-row">
        <input type="hidden" name="branch_id" value="{{ $selectedBranch }}" data-filter-input="branch">
        <input type="hidden" name="group_id" value="{{ $selectedGroup }}" data-filter-input="group">
        @if (! empty($statusOptions))
            <input type="hidden" name="status" value="{{ $selectedStatus }}" data-filter-input="status">
        @endif

        <div class="relative flex-1">
            <label for="{{ $idPrefix }}-search" class="sr-only">{{ $searchLabel }}</label>
            <span class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" aria-hidden="true">search</span>
            <input id="{{ $idPrefix }}-search" name="search" type="search" value="{{ $search }}" maxlength="100"
                data-filter-input="search" placeholder="{{ $searchPlaceholder }}"
                class="field-focus-border h-12 w-full rounded-xl border border-border bg-input pr-4 pl-11 font-body text-sm text-text placeholder:text-muted/60">
        </div>

        {{ $slot }}

        <button type="submit" class="btn-primary h-12 min-h-12 shrink-0 px-4 text-sm">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">search</span>
            <span>Buscar</span>
        </button>
    </form>
</div>
