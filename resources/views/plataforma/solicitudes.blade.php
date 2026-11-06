@extends('layouts.app')

@section('titulo', 'Solicitudes de organización')

@section('contenido')
    <h1 class="h3 mb-3">Solicitudes de organización</h1>

    <h2 class="h5">Pendientes</h2>

    @if ($pendientes->isEmpty())
        <p class="text-muted">No hay solicitudes pendientes.</p>
    @else
        <div class="table-responsive tarjeta mb-4">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th>Recibida</th>
                        <th>Organización</th>
                        <th class="d-none d-md-table-cell">Solicitante</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendientes as $solicitud)
                        <tr>
                            <td class="text-nowrap">{{ $solicitud->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $solicitud->organizacion_nombre }}</td>
                            <td class="d-none d-md-table-cell">{{ $solicitud->solicitante_nombre }}</td>
                            <td class="text-end">
                                <a href="{{ route('plataforma.solicitud', $solicitud) }}" class="btn btn-sm btn-primary">Revisar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="h5">Historial</h2>

    @if ($revisadas->isEmpty())
        <p class="text-muted">Todavía no hay solicitudes revisadas.</p>
    @else
        <div class="table-responsive tarjeta">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th>Organización</th>
                        <th>Estado</th>
                        <th>Revisada</th>
                        <th class="d-none d-md-table-cell">Revisada por</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($revisadas as $solicitud)
                        <tr>
                            <td>{{ $solicitud->organizacion_nombre }}</td>
                            <td>
                                <span class="badge text-bg-{{ $solicitud->estado === \App\Enums\EstadoSolicitud::Aprobada ? 'success' : 'danger' }}">{{ $solicitud->estado->etiqueta() }}</span>
                            </td>
                            <td class="text-nowrap">{{ $solicitud->revisada_en?->format('d/m/Y H:i') }}</td>
                            <td class="d-none d-md-table-cell">{{ $solicitud->revisadaPor?->name ?? '—' }}</td>
                            <td class="text-end">
                                <a href="{{ route('plataforma.solicitud', $solicitud) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $revisadas->links() }}
    @endif
@endsection
