<section class="rounded-2xl border border-border bg-card p-4 shadow-[0_0_15px_rgba(168,85,247,0.15)] md:p-5">
    <header class="mb-4 flex items-center gap-3">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <span class="material-symbols-outlined icon-sm" aria-hidden="true">account_balance_wallet</span>
        </span>
        <h2 class="font-sans text-lg font-semibold tracking-tight text-text">Primer cobro</h2>
    </header>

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
                @foreach ($methods as $paymentMethod)
                    <option value="{{ $paymentMethod }}" @selected(old('method') === $paymentMethod)>{{ $paymentMethod }}
                    </option>
                @endforeach
            </select>
            <span
                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted"
                aria-hidden="true">expand_more</span>
        </div>
        <p class="mt-1 text-xs text-muted">Se registra el cobro de la mensualidad del mes actual junto con el alta.</p>
        @error('method')
            <p id="method-error" class="form-error">{{ $message }}</p>
        @enderror
    </div>
</section>
