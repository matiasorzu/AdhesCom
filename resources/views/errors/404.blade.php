@extends('layouts.app')

@section('titulo', 'Página no encontrada')

@section('contenido')
    <h1 class="h3">Página no encontrada</h1>
    <p class="lead">La página que buscás no existe o ya no está disponible. Revisá que el enlace esté completo.</p>
    <a href="{{ auth()->check() ? route('panel') : url('/') }}" class="btn btn-primary">Volver al inicio</a>
@endsection
