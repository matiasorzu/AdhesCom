@extends('layouts.app')

@section('titulo', 'Acceso denegado')

@section('contenido')
    <h1 class="h3">Acceso denegado</h1>
    <p class="lead">No tenés permiso para acceder a esta página.</p>
    <a href="{{ auth()->check() ? route('panel') : url('/') }}" class="btn btn-primary">Volver al inicio</a>
@endsection
