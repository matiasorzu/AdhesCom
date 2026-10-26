@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <h1 class="h3">Panel del tesorero</h1>
    <p class="lead">Bienvenido/a, {{ auth()->user()->name }}.</p>
    <a href="{{ route('adhesiones.index') }}" class="btn btn-primary">Ver adhesiones</a>
@endsection
