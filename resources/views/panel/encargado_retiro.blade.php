@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <h1 class="h3">Panel del encargado de retiro</h1>
    <p class="lead">Bienvenido/a, {{ auth()->user()->name }}.</p>
    <a href="{{ route('retiro.formulario') }}" class="btn btn-primary btn-lg">Validar QR de retiro</a>
@endsection
