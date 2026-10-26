@extends('layouts.app')

@section('titulo', 'Panel')

@section('contenido')
    <h1 class="h3">Panel del administrador de plataforma</h1>
    <p class="lead">Bienvenido/a, {{ auth()->user()->name }}. Desde aquí vas a administrar las organizaciones de la plataforma.</p>
    <a href="{{ route('plataforma.solicitudes') }}" class="btn btn-primary">Solicitudes de organización</a>
@endsection
