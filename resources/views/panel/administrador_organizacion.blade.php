@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <h1 class="h3">Panel del administrador de organización</h1>
    <p class="lead">Bienvenido/a, {{ auth()->user()->name }}. Desde aquí vas a administrar tu organización.</p>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('adhesiones.index') }}" class="btn btn-primary">Ver adhesiones</a>
        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-primary">Usuarios</a>
        <a href="{{ route('reportes.adherentes') }}" class="btn btn-outline-primary">Reporte por adherente</a>
    </div>
@endsection
