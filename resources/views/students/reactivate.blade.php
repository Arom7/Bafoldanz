@extends('layouts.app')

@section('title', 'Reactivar bailarín · BAFOLDANZ Digital')

@section('content')
    @php
        $selectedGroup = old('group_id', $student->registration?->group_id ?? '');
        $fee = old('fee', $student->fee);
        $paymentDay = old('payment_day', $student->payment_day);
        $isPromo = old('is_promo', $student->is_promo);
    @endphp

    <h1 class="font-sans text-2xl font-bold tracking-tight text-text md:text-3xl">Reactivar bailarín</h1>
    <p class="mt-1 font-body text-sm text-muted">
        {{ $student->name }} · retirado el {{ $student->retired_at?->format('d/m/Y') }}
    </p>

    <form method="POST" action="{{ route('students.toggle', $student) }}" data-student-form
        class="mt-6 flex flex-col gap-6 pb-15 md:pb-0">
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="reactivate">

        @include('students.partials._group-select', [
            'title' => 'Elenco de reingreso',
            'groups' => $groups,
            'selectedGroup' => $selectedGroup,
        ])

        @include('students.partials._billing', [
            'title' => 'Nueva mensualidad y cobros',
            'fee' => $fee,
            'paymentDay' => $paymentDay,
            'isPromo' => $isPromo,
        ])

        <div class="grid gap-3 md:flex md:flex-wrap">
            <button type="submit" class="btn-primary w-full md:w-auto">Reactivar bailarín</button>
            <a href="{{ route('students.index') }}" class="btn-secondary w-full md:w-auto">Cancelar</a>
        </div>
    </form>
@endsection
