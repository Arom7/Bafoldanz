@extends('layouts.app')

@section('title', 'Editar bailarín · BAFOLDANZ Digital')

@section('content')
    <h1 class="font-sans text-2xl font-bold tracking-tight text-text md:text-3xl">Editar bailarín</h1>

    @include('students._form', [
        'action' => route('students.update', $student),
        'method' => 'PUT',
        'submitLabel' => 'Guardar cambios',
    ])
@endsection
