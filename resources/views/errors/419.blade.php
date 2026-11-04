@extends('layouts.app')

@section('titulo', 'La página venció')

@section('contenido')
    <h1 class="h3">La página venció</h1>
    <p class="lead">Pasó mucho tiempo desde que abriste el formulario. Volvé atrás, recargá la página e intentá de nuevo.</p>
    <a href="{{ url()->previous() }}" class="btn btn-primary">Volver atrás</a>
@endsection
