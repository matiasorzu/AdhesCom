@extends('layouts.app')

@section('titulo', 'Demasiados intentos')

@section('contenido')
    <h1 class="h3">Demasiados intentos</h1>
    <p class="lead">Hiciste muchas solicitudes seguidas. Esperá un minuto y volvé a intentar.</p>
    <a href="{{ url()->previous() }}" class="btn btn-primary">Volver atrás</a>
@endsection
