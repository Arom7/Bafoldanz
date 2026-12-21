@extends('layouts.app')

@section('title', 'Pagos · BAFOLDANZ Digital')

@section('content')
    @php
        $collected = number_format((float) $summary['collected'], 2, ',', '.');
        $paidHint = $summary['paid'] === 1 ? 'pago registrado' : 'pagos registrados';
        $pendingHint = $summary['pending'] === 1 ? 'bailarín por cobrar' : 'bailarines por cobrar';
        $selectedMonthLabel = ucfirst(
            \Illuminate\Support\Carbon::createFromFormat('!Y-m', $filters['month'], config('app.timezone'))
                ->translatedFormat('F Y')
        );
    @endphp

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-start gap-3">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-primary/30 bg-primary/10 text-primary">
                <span class="material-symbols-outlined icon-md" aria-hidden="true">payments</span>
            </span>
            <div>
                <p class="font-sans text-[11px] font-bold tracking-[0.16em] text-primary uppercase">Cobros</p>
                <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Pagos</h1>
                <p class="mt-1 text-xs text-muted">Estado del mes, totales e historial reciente.</p>
            </div>
        </div>
        <a href="{{ route('payments.create') }}" class="btn-primary w-full sm:w-auto">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">add_card</span>
            <span>Registrar pago</span>
        </a>
    </div>

    <section aria-label="Resumen del mes" class="grid grid-cols-2 gap-3 md:grid-cols-3">
        <x-ui.stat label="Pagados" :value="$summary['paid']" icon="task_alt" tone="tertiary" :hint="$paidHint" />

        <x-ui.stat label="Pendientes" :value="$summary['pending']" icon="pending_actions" tone="warning"
            :hint="$pendingHint" />

        <x-ui.stat class="col-span-2 md:col-span-1" label="Recaudado" :value="'Bs. '.$collected"
            icon="account_balance_wallet" tone="violet" hint="ingresos del mes" />
    </section>

    <x-filters.panel :action="route('payments.index')" :branches="$branches" :groups="$groups" :filters="$filters"
        :total="$students->total()" :show-total="false" id-prefix="payments" status-label="Estado"
        :status-options="['' => 'Todos', 'pending' => 'Pendientes', 'paid' => 'Pagados']">
        <x-ui.month-selector id="payments-month" :value="$filters['month']" label="Mes"
            class="sm:w-44 sm:shrink-0" />
    </x-filters.panel>

    <section class="overflow-hidden rounded-3xl border border-border bg-surface" aria-labelledby="monthly-payments-title">
        <div
            class="flex flex-col gap-3 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:px-5">
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-tertiary/25 bg-tertiary/10 text-tertiary">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">receipt_long</span>
                </span>
                <div class="min-w-0">
                    <h2 id="monthly-payments-title" class="font-sans text-base font-bold text-white">Listado mensual</h2>
                    <p class="truncate text-xs text-muted">Estado de pagos de {{ $selectedMonthLabel }}.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <button type="button" data-filter-clear-target="payments-filters" hidden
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
                    $isPaid = $student->payment_status === 'paid';
                    $initials = \Illuminate\Support\Str::upper(
                        str($student->name)
                            ->squish()
                            ->explode(' ')
                            ->take(2)
                            ->map(fn (string $word): string => mb_substr($word, 0, 1))
                            ->implode('')
                    );
                    $lastPaidLabel = $student->last_paid_month
                        ? \Illuminate\Support\Carbon::createFromFormat(
                            '!Y-m',
                            $student->last_paid_month,
                            config('app.timezone'),
                        )->translatedFormat('F Y')
                        : null;
                    $cardHover = $isPaid ? 'hover:border-tertiary/40' : 'hover:border-warning/40';
                    $avatarClass = $isPaid
                        ? 'border-tertiary/40 bg-tertiary/10 text-tertiary'
                        : 'border-warning/40 bg-warning/10 text-warning';
                @endphp
                <article
                    class="{{ $cardHover }} flex flex-col rounded-2xl border border-border bg-surface-alt p-4 transition-colors">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="{{ $avatarClass }} flex h-11 w-11 shrink-0 items-center justify-center rounded-full border font-sans text-sm font-bold tracking-wide">
                                {{ $initials !== '' ? $initials : '—' }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-sans text-[15px] font-bold text-white">{{ $student->name }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($group)
                                        <span class="chip max-w-full">
                                            <span class="material-symbols-outlined" aria-hidden="true">diversity_3</span>
                                            <span class="min-w-0 truncate">{{ $group->groupType?->name ?? 'Grupo' }}</span>
                                        </span>
                                        @if ($group->branch)
                                            <span class="chip max-w-full border-violet/30 bg-violet/10 text-violet">
                                                <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                                                <span class="min-w-0 truncate">{{ $group->branch->name }}</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="chip">Sin grupo asignado</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span
                            class="{{ $isPaid ? 'pill-ok' : 'pill-warning' }} inline-flex shrink-0 items-center gap-1.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                            {{ $isPaid ? 'Pagado' : 'Pendiente' }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-border/70 bg-surface/50 px-3 py-2.5">
                        <div class="min-w-0">
                            <dt class="text-[10px] font-bold tracking-wider text-muted uppercase">Mensualidad</dt>
                            <dd class="mt-1 flex items-center gap-1.5 text-xs font-bold text-secondary">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">payments</span>
                                Bs. {{ number_format((float) $student->fee, 2, ',', '.') }}
                            </dd>
                        </div>
                        <div class="min-w-0 text-right">
                            <dt class="text-[10px] font-bold tracking-wider text-muted uppercase">Último mes pagado</dt>
                            <dd
                                class="mt-1 truncate text-xs font-semibold {{ $lastPaidLabel ? 'text-white' : 'text-muted' }}">
                                {{ $lastPaidLabel ?? 'Sin pagos previos' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-border/70 pt-4">
                        @if ($student->active)
                            <a href="{{ route('payments.create', ['student_id' => $student->id]) }}"
                                class="{{ $isPaid ? 'action-btn' : 'btn-primary w-full' }}"
                                aria-label="Cobrar a {{ $student->name }}">
                                <span class="material-symbols-outlined {{ $isPaid ? '' : 'icon-sm' }}"
                                    aria-hidden="true">payments</span>
                                <span>Cobrar</span>
                            </a>
                        @else
                            <span
                                class="inline-flex w-full items-center justify-center gap-2 rounded-[14px] border border-border bg-surface px-4 py-3 text-xs font-bold text-muted">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_off</span>
                                Bailarín retirado
                            </span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state col-span-full flex flex-col items-center p-8">
                    <span
                        class="flex h-14 w-14 items-center justify-center rounded-full border border-border bg-surface text-muted/70">
                        <span class="material-symbols-outlined text-3xl"
                            aria-hidden="true">{{ ($filters['status'] ?? null) === 'pending' ? 'task_alt' : 'receipt_long' }}</span>
                    </span>
                    @if (($filters['status'] ?? null) === 'pending')
                        <h3 class="mt-4 mb-2 font-sans text-base font-bold text-white">No hay pendientes</h3>
                        <p class="max-w-sm text-sm text-muted">No hay bailarines pendientes con los filtros seleccionados.
                        </p>
                    @else
                        <h3 class="mt-4 mb-2 font-sans text-base font-bold text-white">Sin pagos este mes</h3>
                        <p class="max-w-sm text-sm text-muted">No hay bailarines dentro de la ventana de cobro para
                            {{ $selectedMonthLabel }} con los filtros seleccionados.</p>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($students->hasPages())
            <div
                class="flex flex-col gap-3 border-t border-border px-4 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-5">
                <span class="text-xs text-muted">{{ $students->firstItem() }}–{{ $students->lastItem() }} de
                    {{ $students->total() }}</span>
                <div class="flex flex-wrap items-center justify-between gap-2 sm:justify-end"
                    aria-label="Paginación de pagos">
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

    <section class="overflow-hidden rounded-3xl border border-border bg-surface" aria-labelledby="recent-payments-title">
        <div
            class="flex flex-col gap-3 border-b border-border px-4 py-4 sm:flex-row sm:items-center sm:justify-between md:px-5">
            <div class="flex min-w-0 items-center gap-3">
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-violet/25 bg-violet/10 text-violet">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">history</span>
                </span>
                <div class="min-w-0">
                    <h2 id="recent-payments-title" class="font-sans text-base font-bold text-white">Historial reciente</h2>
                    <p class="truncate text-xs text-muted">Últimos 30 pagos vigentes registrados.</p>
                </div>
            </div>
            @if ($recentPayments->isNotEmpty())
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full border border-violet/25 bg-violet/10 px-3 py-1.5 text-xs font-bold text-violet sm:self-auto">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">receipt_long</span>
                    {{ $recentPayments->count() }} {{ $recentPayments->count() === 1 ? 'pago' : 'pagos' }}
                </span>
            @endif
        </div>

        @if ($recentPayments->isEmpty())
            <div class="empty-state m-4 flex flex-col items-center p-8 md:m-5">
                <span
                    class="flex h-14 w-14 items-center justify-center rounded-full border border-border bg-surface text-muted/70">
                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">history_toggle_off</span>
                </span>
                <h3 class="mt-4 mb-2 font-sans text-base font-bold text-white">Sin pagos recientes</h3>
                <p class="max-w-sm text-sm text-muted">Todavía no se ha registrado ningún pago vigente.</p>
            </div>
        @else
            <ul class="divide-y divide-border">
                @foreach ($recentPayments as $payment)
                    @php
                        $paymentStudent = $payment->ticket?->student;
                        $paymentMonthLabel = \Illuminate\Support\Carbon::createFromFormat(
                            '!Y-m',
                            $payment->month,
                            config('app.timezone'),
                        )->translatedFormat('F Y');
                    @endphp
                    <li class="flex flex-col gap-3 px-4 py-4 md:flex-row md:items-center md:justify-between md:px-5">
                        <div class="flex min-w-0 items-start gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-tertiary/25 bg-tertiary/10 text-tertiary">
                                <span class="material-symbols-outlined icon-sm" aria-hidden="true">receipt_long</span>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate font-sans text-sm font-bold text-white">
                                    {{ $paymentStudent?->name ?? 'Bailarín eliminado' }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="chip">
                                        <span class="material-symbols-outlined" aria-hidden="true">calendar_month</span>
                                        {{ $paymentMonthLabel }}
                                    </span>
                                    <span class="chip">
                                        <span class="material-symbols-outlined"
                                            aria-hidden="true">{{ $payment->method === 'Pago por QR' ? 'qr_code_2' : 'payments' }}</span>
                                        {{ $payment->method }}
                                    </span>
                                </div>
                                <p class="mt-1.5 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] text-muted">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">event</span>
                                        {{ $payment->paid_at->format('d/m/Y') }}
                                    </span>
                                    <span aria-hidden="true">·</span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">person</span>
                                        {{ $payment->receivedBy?->name ?? '—' }}
                                    </span>
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center justify-between gap-3 md:justify-end">
                            <p class="font-sans text-base font-extrabold text-white tabular-nums md:text-right">
                                Bs. {{ number_format((float) $payment->amount, 2, ',', '.') }}
                            </p>
                            <form method="POST" action="{{ route('payments.void', $payment) }}" data-void-payment-form
                                data-student-name="{{ $paymentStudent?->name ?? 'Bailarín eliminado' }}"
                                data-payment-month="{{ $paymentMonthLabel }}" class="m-0">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="void_reason" value="">
                                <button type="submit"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-danger/30 bg-danger/10 px-3 text-xs font-bold text-danger transition-colors hover:border-danger/50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus"
                                    aria-label="Anular pago de {{ $paymentStudent?->name ?? 'bailarín eliminado' }}">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">undo</span>
                                    <span>Anular</span>
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
