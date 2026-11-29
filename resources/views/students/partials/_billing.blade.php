<section class="rounded-2xl border border-border bg-card p-4 shadow-[0_0_15px_rgba(168,85,247,0.15)] md:p-5">
    <header class="mb-4 flex items-center gap-3">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <span class="material-symbols-outlined icon-sm">payments</span>
        </span>
        <h2 class="font-sans text-lg font-semibold tracking-tight text-text">{{ $title }}</h2>
    </header>

    <div
        class="mt-4 flex min-h-12 items-center justify-between gap-4 rounded-xl border border-border bg-surface-alt p-4 pb-8">
        <div class="min-w-0">
            <span id="promo-label" class="block font-body text-sm font-semibold text-text">¿Aplica tarifa con
                promoción?</span>
            <span id="promo-help" class="mt-1 block text-xs text-muted">Si está desactivado, la mensualidad toma
                la tarifa registrada de la sucursal del grupo elegido; actívalo para ingresar una tarifa
                promocional.</span>
        </div>
        <label class="toggle shrink-0">
            <input type="hidden" name="is_promo" value="0">
            <input id="is_promo" type="checkbox" name="is_promo" value="1" role="switch"
                aria-labelledby="promo-label" aria-describedby="promo-help" @checked((bool) $isPromo)>
            <span class="toggle-slider"></span>
        </label>
    </div>
    @error('is_promo')
        <p class="form-error">{{ $message }}</p>
    @enderror

    <div class="grid grid-cols-1 gap-4 py-4 md:grid-cols-2">
        <div class="min-w-0">
            <label for="fee" class="mb-2 block font-body text-sm font-semibold text-text">Mensualidad
                (Bs.)</label>
            <div class="relative min-w-0">
                <span
                    class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">payments</span>
                <input id="fee" name="fee" type="number" step="0.01" min="0" max="9999.99"
                    inputmode="decimal" autocomplete="off" value="{{ $fee }}" required
                    @readonly(!(bool) $isPromo)
                    @error('fee') aria-invalid="true" aria-describedby="fee-error" @enderror
                    class="field-focus-border h-12 w-full max-w-full rounded-xl border border-border bg-input pl-11 pr-4 font-body text-base text-text read-only:cursor-not-allowed read-only:bg-surface-alt">
            </div>
            @error('fee')
                <p id="fee-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0">
            <label for="payment_day" class="mb-2 block font-body text-sm font-semibold text-text">Día de cobro
                mensual</label>
            <div class="relative min-w-0">
                <span
                    class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">calendar_month</span>
                <select id="payment_day" name="payment_day" required
                    @error('payment_day') aria-invalid="true" aria-describedby="payment_day-error" @enderror
                    class="field-focus-border h-12 w-full max-w-full appearance-none rounded-xl border border-border bg-input pl-11 pr-10 font-body text-base text-text">
                    @for ($day = 1; $day <= 28; $day++)
                        <option value="{{ $day }}" @selected((int) $paymentDay === $day)>Día {{ $day }}
                            de cada mes</option>
                    @endfor
                </select>
                <span
                    class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted">expand_more</span>
            </div>
            @error('payment_day')
                <p id="payment_day-error" class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
