@extends('layouts.app')

@section('title', 'Registrar pago · BAFOLDANZ Digital')

@section('content')
    @php
        $selectedTicketId = (string) old(
            'ticket_id',
            $students->firstWhere('id', (int) $selectedStudentId)?->ticket?->id ?? '',
        );
        $selectedStudent = $students->first(
            fn ($student) => (string) $student->ticket?->id === $selectedTicketId,
        );
        $feePreview = $selectedStudent?->fee ?? '';
    @endphp

    <div class="flex items-start gap-3">
        <span
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-primary/30 bg-primary/10 text-primary">
            <span class="material-symbols-outlined icon-md" aria-hidden="true">payments</span>
        </span>
        <div>
            <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Cobros</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Registrar pago</h1>
            <p class="mt-1 text-xs text-muted">Registra la mensualidad y renueva las 13 clases del ticket.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('payments.store') }}" data-payment-form
        class="flex flex-col gap-6 pb-15 md:pb-0">
        @csrf

        <section class="rounded-2xl border border-border bg-card p-4 shadow-[0_0_15px_rgba(168,85,247,0.15)] md:p-5">
            <header class="mb-4 flex items-center gap-3">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <span class="material-symbols-outlined icon-sm" aria-hidden="true">receipt_long</span>
                </span>
                <h2 class="font-sans text-lg font-semibold tracking-tight text-text">Datos del pago</h2>
            </header>

            <div class="flex flex-col gap-4">
                <div class="min-w-0">
                    <label for="ticket_id" class="mb-2 block font-body text-sm font-semibold text-text">
                        Bailarín <span class="text-primary">*</span>
                    </label>
                    <div class="relative min-w-0">
                        <span
                            class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-muted"
                            aria-hidden="true">person</span>
                        <select id="ticket_id" name="ticket_id" required
                            @error('ticket_id') aria-invalid="true" aria-describedby="ticket_id-error" @enderror
                            class="field-focus-border h-12 w-full max-w-full appearance-none rounded-xl border border-border bg-input pl-11 pr-10 font-body text-base text-text">
                            <option value="">Selecciona un bailarín</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->ticket?->id }}" data-fee="{{ $student->fee }}"
                                    @selected($selectedTicketId === (string) $student->ticket?->id)>
                                    {{ $student->name }}@if ($student->group)
                                        · {{ $student->group->groupType?->name }} ({{ $student->branch?->name }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <span
                            class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted"
                            aria-hidden="true">expand_more</span>
                    </div>
                    @error('ticket_id')
                        <p id="ticket_id-error" class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="min-w-0">
                        <label for="month" class="mb-2 block font-body text-sm font-semibold text-text">
                            Mes que se cobra <span class="text-primary">*</span>
                        </label>
                        <div class="relative min-w-0">
                            <span
                                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted"
                                aria-hidden="true">calendar_month</span>
                            <input id="month" name="month" type="month" required
                                value="{{ old('month', $defaultMonth) }}" max="{{ $defaultMonth }}"
                                @error('month') aria-invalid="true" aria-describedby="month-error" @enderror
                                class="field-focus-border h-12 w-full max-w-full rounded-xl border border-border bg-input pl-11 pr-4 font-body text-base text-text">
                        </div>
                        <p class="mt-1 text-xs text-muted">Mes actual o anteriores, dentro de la ventana de cobro.</p>
                        @error('month')
                            <p id="month-error" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0">
                        <label for="method" class="mb-2 block font-body text-sm font-semibold text-text">
                            Método de pago <span class="text-primary">*</span>
                        </label>
                        <div class="relative min-w-0">
                            <span
                                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 z-10 -translate-y-1/2 text-muted"
                                aria-hidden="true">account_balance_wallet</span>
                            <select id="method" name="method" required
                                @error('method') aria-invalid="true" aria-describedby="method-error" @enderror
                                class="field-focus-border h-12 w-full max-w-full appearance-none rounded-xl border border-border bg-input pl-11 pr-10 font-body text-base text-text">
                                <option value="">Selecciona un método</option>
                                @foreach ($methods as $method)
                                    <option value="{{ $method }}" @selected(old('method') === $method)>{{ $method }}
                                    </option>
                                @endforeach
                            </select>
                            <span
                                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted"
                                aria-hidden="true">expand_more</span>
                        </div>
                        @error('method')
                            <p id="method-error" class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="min-w-0">
                    <label for="payment-fee" class="mb-2 block font-body text-sm font-semibold text-text">
                        Monto a cobrar (Bs.)
                    </label>
                    <div class="relative min-w-0">
                        <span
                            class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted"
                            aria-hidden="true">payments</span>
                        <input id="payment-fee" type="text" value="{{ $feePreview }}" placeholder="Selecciona un bailarín"
                            readonly aria-describedby="payment-fee-help"
                            class="h-12 w-full max-w-full rounded-xl border border-border bg-surface-alt pl-11 pr-4 font-body text-base text-text read-only:cursor-not-allowed">
                    </div>
                    <p id="payment-fee-help" class="mt-1 text-xs text-muted">Se toma de la mensualidad vigente del
                        bailarín.</p>
                </div>
            </div>
        </section>

        <div class="grid gap-3 md:flex md:flex-wrap">
            <button type="submit" class="btn-primary w-full md:w-auto">Registrar pago</button>
            <a href="{{ route('students.index') }}" class="btn-secondary w-full md:w-auto">Cancelar</a>
        </div>
    </form>
@endsection
