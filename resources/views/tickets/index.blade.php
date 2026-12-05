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
        <div class="flex items-center gap-2 text-sm font-semibold text-white">
            <span class="material-symbols-outlined icon-sm text-primary" aria-hidden="true">search</span>
            <span>Buscar</span>
        </div>

        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="search" class="sr-only">Buscar por nombre del bailarín</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Buscar por nombre del bailarín"
                    class="field-focus-border h-12 w-full rounded-xl border border-border bg-input px-4 font-body text-base text-text placeholder:text-muted/70">
            </div>
            <button type="submit" class="btn-primary w-full sm:w-auto">
                <span class="material-symbols-outlined icon-sm" aria-hidden="true">filter_list</span>
                <span>Buscar</span>
            </button>
        </div>
    </form>

    <div class="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-border bg-surface/60 px-6 py-12 text-center">
        <span class="material-symbols-outlined icon-lg text-primary" aria-hidden="true">confirmation_number</span>
        <p class="font-sans text-base font-bold text-white">Tickets en preparación</p>
        <p class="max-w-sm text-sm text-muted">La ruta ya está disponible. El listado con saldo e historial llega en la Fase 2.</p>
    </div>
@endsection
