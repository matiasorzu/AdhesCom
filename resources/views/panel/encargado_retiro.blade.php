@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <h1 class="h3">Panel del encargado de retiro</h1>
    <p class="lead">Bienvenido/a, {{ auth()->user()->name }}.</p>
@endsection
