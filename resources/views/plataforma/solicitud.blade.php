@extends('layouts.app')

@section('titulo', 'Solicitud de organización')

@php($estado = $solicitud->estado)

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">{{ $solicitud->organizacion_nombre }}</h1>
        <a href="{{ route('plataforma.solicitudes') }}" class="btn btn-outline-secondary">Volver a las solicitudes</a>
    </div>

    @if (session('aviso'))
        <div class="alert alert-warning" role="alert">{{ session('aviso') }}</div>
    @endif

    @if (session('correo_fallido'))
        <div class="alert alert-danger" role="alert">
            <h2 class="h6 alert-heading">El correo no se envió</h2>
            <p class="mb-0">{{ session('correo_fallido') }}</p>
        </div>
    @endif

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Estado</dt>
                <dd class="col-sm-8">
                    <span class="badge text-bg-{{ match ($estado) { \App\Enums\EstadoSolicitud::Aprobada => 'success', \App\Enums\EstadoSolicitud::Rechazada => 'danger', default => 'warning' } }}">{{ $estado->etiqueta() }}</span>
                </dd>

                <dt class="col-sm-4">Recibida</dt>
                <dd class="col-sm-8">{{ $solicitud->created_at->format('d/m/Y H:i') }}</dd>

                <dt class="col-sm-4">Organización</dt>
                <dd class="col-sm-8 text-break">{{ $solicitud->organizacion_nombre }}</dd>

                <dt class="col-sm-4">Solicitante</dt>
                <dd class="col-sm-8 text-break">{{ $solicitud->solicitante_nombre }}</dd>

                <dt class="col-sm-4">Correo</dt>
                <dd class="col-sm-8 text-break">{{ $solicitud->solicitante_correo }}</dd>

                <dt class="col-sm-4">Teléfono</dt>
                <dd class="col-sm-8">{{ $solicitud->solicitante_telefono }}</dd>

                <dt class="col-sm-4">Nota</dt>
                <dd class="col-sm-8">
                    @if ($solicitud->nota)
                        <a href="{{ route('plataforma.nota', $solicitud) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Ver la nota</a>
                    @else
                        <span class="text-muted">Sin nota (solicitud anterior a este requisito)</span>
                    @endif
                </dd>

                @if ($solicitud->revisada_en)
                    <dt class="col-sm-4">Revisada</dt>
                    <dd class="col-sm-8">{{ $solicitud->revisada_en->format('d/m/Y H:i') }} por {{ $solicitud->revisadaPor?->name ?? '—' }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @if ($estado === \App\Enums\EstadoSolicitud::Pendiente)
        <div class="alert alert-secondary" role="alert">
            Antes de aprobar, verificá que la nota esté validada por el ente regulador. Al aprobar se envían las credenciales al solicitante.
        </div>
        <div class="d-flex flex-column flex-sm-row gap-2">
            <form method="POST" action="{{ route('plataforma.aprobar', $solicitud) }}"
                onsubmit="return confirm('¿Aprobar esta solicitud? Se va a crear la organización y su administrador, y se le enviarán las credenciales por correo.')">
                @csrf
                <button type="submit" class="btn btn-primary w-100">Aprobar</button>
            </form>
            <form method="POST" action="{{ route('plataforma.rechazar', $solicitud) }}"
                onsubmit="return confirm('¿Rechazar esta solicitud? Se le enviará un correo al solicitante, sin el motivo.')">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100">Rechazar</button>
            </form>
        </div>
    @elseif ($estado === \App\Enums\EstadoSolicitud::Aprobada)
        <form method="POST" action="{{ route('plataforma.reenviar', $solicitud) }}"
            onsubmit="return confirm('¿Reenviar las credenciales? Se va a generar una nueva contraseña provisoria y la anterior dejará de funcionar.')">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Reenviar credenciales</button>
        </form>
    @endif
@endsection
