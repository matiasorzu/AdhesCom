@extends('layouts.app')

@section('titulo', 'Adhesiones disponibles')

@php($guaranies = fn (int $monto) => 'Gs. '.number_format($monto, 0, ',', '.'))

@section('contenido')
    <div class="text-center py-3 py-md-4">
        <h1 class="h2">Bienvenido/a a {{ config('app.name') }}</h1>
        <p class="lead mb-4">Sistema de gestión de adhesiones comunitarias. Elegí una adhesión para colaborar.</p>

        <form method="GET" action="{{ route('inicio') }}" role="search" class="row justify-content-center g-2">
            <div class="col-12 col-md-7 col-lg-6">
                <label for="q" class="visually-hidden">Buscar adhesión</label>
                <input type="search" id="q" name="q" value="{{ $busqueda }}" maxlength="100" class="form-control form-control-lg"
                    placeholder="Buscar por motivo u organización">
            </div>
            <div class="col-12 col-md-auto d-grid">
                <button type="submit" class="btn btn-primary btn-lg">Buscar</button>
            </div>
        </form>
    </div>

    @if ($busqueda !== '')
        <p class="text-muted">
            Resultados para «{{ $busqueda }}».
            <a href="{{ route('inicio') }}">Ver todas</a>
        </p>
    @endif

    @if ($adhesiones->isEmpty())
        <div class="alert alert-info">
            {{ $busqueda !== '' ? 'No hay adhesiones abiertas que coincidan con la búsqueda.' : 'Por ahora no hay adhesiones abiertas.' }}
        </div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-3">
            @foreach ($adhesiones as $adhesion)
                @php($resumen = $resumenes[$adhesion->id])
                <div class="col">
                    <div class="card shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <p class="text-muted small mb-1">{{ $adhesion->organizacion->nombre }}</p>
                            <h2 class="h5">{{ $adhesion->motivo }}</h2>
                            <p class="mb-1"><span class="fw-semibold">{{ $guaranies($adhesion->precio_unitario) }}</span> por unidad</p>
                            <p class="small text-muted">Hasta el {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</p>

                            <div class="mt-auto">
                                @include('publico._progreso')
                                <p class="small text-muted mt-1 mb-3">{{ $resumen['disponibles'] }} disponibles</p>

                                <div class="d-flex gap-2">
                                    <a href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}" class="btn btn-primary flex-fill">Colaborar</a>
                                    <a href="{{ route('publico.avance', $adhesion->codigo_publico) }}" class="btn btn-outline-secondary">Ver avance</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $adhesiones->links() }}
    @endif

    <p class="text-center text-muted mt-4 mb-0">
        ¿Tu organización quiere publicar una adhesión?
        <a href="{{ route('solicitudes.formulario') }}">Solicitá su registro</a>.
    </p>
@endsection
