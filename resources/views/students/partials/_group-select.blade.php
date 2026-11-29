<section class="rounded-2xl border border-border bg-card p-4 shadow-[0_0_15px_rgba(168,85,247,0.15)] md:p-5">
    <header class="mb-4 flex items-center gap-3">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <span class="material-symbols-outlined icon-sm">groups_2</span>
        </span>
        <h2 class="font-sans text-lg font-semibold tracking-tight text-text">{{ $title }}</h2>
    </header>

    <div class="min-w-0">
        <label for="group_id" class="mb-2 block font-body text-sm font-semibold text-text">Sucursal y Grupo <span
                class="text-primary">*</span></label>
        <div class="relative min-w-0">
            <span
                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">storefront</span>
            <select id="group_id" name="group_id" required
                @error('group_id') aria-invalid="true" aria-describedby="group_id-error" @enderror
                class="field-focus-border h-12 w-full max-w-full appearance-none rounded-xl border border-border bg-input pl-11 pr-10 font-body text-base text-text">
                <option value="">Selecciona un grupo</option>
                @foreach ($groups as $group)
                    <option value="{{ $group->id }}" data-branch-fee="{{ $group->branch->default_fee }}"
                        @selected((string) $selectedGroup === (string) $group->id)>
                        {{ $group->groupType->name }} - {{ $group->branch->name }} ({{ $group->hour_start }} -
                        {{ $group->hour_end }})
                    </option>
                @endforeach
            </select>
            <span
                class="material-symbols-outlined icon-md pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted">expand_more</span>
        </div>
        @error('group_id')
            <p id="group_id-error" class="form-error">{{ $message }}</p>
        @enderror
    </div>
</section>
