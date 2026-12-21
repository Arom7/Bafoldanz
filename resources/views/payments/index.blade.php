@extends('layouts.app')

@section('title', 'Pagos · BAFOLDANZ Digital')

@section('content')
    {{-- Vista provisional de P2-B5: la UI completa se construye en P2-F1..F4. --}}
    <div class="flex items-start gap-3">
        <span
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-primary/30 bg-primary/10 text-primary">
            <span class="material-symbols-outlined icon-md" aria-hidden="true">payments</span>
        </span>
        <div>
            <p class="font-sans text-[11px] font-bold uppercase tracking-[0.16em] text-primary">Cobros</p>
            <h1 class="font-sans text-2xl font-bold tracking-tight text-white md:text-3xl">Pagos</h1>
            <p class="mt-1 text-xs text-muted">Estado del mes, totales e historial reciente.</p>
        </div>
    </div>

    <section class="rounded-2xl border border-border bg-card p-4 text-sm text-text md:p-5">
        <p>Mes: <strong>{{ $filters['month'] }}</strong></p>
        <p>Pagados: <strong>{{ $summary['paid'] }}</strong></p>
        <p>Pendientes: <strong>{{ $summary['pending'] }}</strong></p>
        <p>Recaudado: <strong>Bs. {{ $summary['collected'] }}</strong></p>
    </section>
@endsection
