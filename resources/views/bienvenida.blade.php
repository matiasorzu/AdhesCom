@extends('layouts.app')

@section('titulo', 'Bienvenida')

@section('contenido')
    <h1 class="h3">Bienvenido/a</h1>
    <p class="lead">Sistema de gestión de adhesiones comunitarias.</p>
    <a href="{{ route('solicitudes.formulario') }}" class="btn btn-outline-primary">Solicitar una organización</a>
@endsection
