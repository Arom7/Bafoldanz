@php
    $editing = isset($student) && $student !== null;
    $selectedGroup = old('group_id', $editing ? $student->registration?->group_id : '');
    $fee = old('fee', $editing ? $student->fee : '');
    $paymentDay = old('payment_day', $editing ? $student->payment_day : '');
    $isPromo = old('is_promo', $editing ? $student->is_promo : false);
@endphp

<form method="POST" action="{{ $action }}" data-student-form class="flex flex-col gap-6 pb-15 md:pb-0">
    @csrf
    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <section class="rounded-2xl border border-border bg-card p-4 shadow-[0_0_15px_rgba(168,85,247,0.15)] md:p-5">
        <header class="mb-4 flex items-center gap-3">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <span class="material-symbols-outlined icon-sm">person</span>
            </span>
            <h2 class="font-sans text-lg font-semibold tracking-tight text-text">Datos personales</h2>
        </header>

        <div class="min-w-0">
            <label for="name" class="mb-2 block font-body text-sm font-semibold text-text">Nombre del bailarín <span
                    class="text-primary">*</span></label>
            <div class="relative min-w-0">
                <span
                    class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">badge</span>
                <input id="name" name="name" type="text" maxlength="120" autocomplete="name"
                    value="{{ old('name', $editing ? $student->name : '') }}"
                    placeholder="Ej. Mateo Alejandro Quispe Flores" required
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    class="field-focus-border h-12 w-full max-w-full rounded-xl border border-border bg-input pl-11 pr-4 font-body text-base text-text placeholder:text-muted/60">
            </div>
            @error('name')
                <p id="name-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </section>

    @include('students.partials._group-select', [
        'title' => 'Asignación de elenco',
        'groups' => $groups,
        'selectedGroup' => $selectedGroup,
    ])

    @include('students.partials._billing', [
        'title' => 'Mensualidad y cobros',
        'fee' => $fee,
        'paymentDay' => $paymentDay,
        'isPromo' => $isPromo,
    ])

    @isset($methods)
        @include('students.partials._payment-method', ['methods' => $methods])
    @endisset

    <div class="grid gap-3 md:flex md:flex-wrap">
        <button type="submit" class="btn-primary w-full md:w-auto">{{ $submitLabel ?? 'Guardar bailarín' }}</button>
        <a href="{{ route('students.index') }}" class="btn-secondary w-full md:w-auto">Cancelar</a>
    </div>
</form>
