@extends('layouts.app')

@section('titulo', 'Adhesiones')

@php($esAdministrador = auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion)

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Adhesiones</h1>
        @if ($esAdministrador)
            <a href="{{ route('adhesiones.create') }}" class="btn btn-primary">Nueva adhesión</a>
        @endif
    </div>

    @if ($adhesiones->isEmpty())
        <p class="text-muted">Todavía no hay adhesiones.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped align-middle bg-white">
                <thead>
                    <tr>
                        <th>Motivo</th>
                        {{-- En pantallas chicas se ocultan; se ven en el detalle. --}}
                        <th class="d-none d-md-table-cell">Categoría</th>
                        <th class="d-none d-md-table-cell">Inicio</th>
                        <th>Fin</th>
                        <th class="text-end">Precio unitario</th>
                        <th class="text-end d-none d-md-table-cell">Unidades</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adhesiones as $adhesion)
                        @php($modificable = $adhesion->puedeModificarse())
                        <tr>
                            <td>{{ $adhesion->motivo }}</td>
                            <td class="d-none d-md-table-cell">{{ $adhesion->categoria }}</td>
                            <td class="d-none d-md-table-cell">{{ $adhesion->fecha_inicio->format('d/m/Y H:i') }}</td>
                            <td>{{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</td>
                            <td class="text-end">Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}</td>
                            <td class="text-end d-none d-md-table-cell">{{ $adhesion->cantidad_unidades }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('adhesiones.show', $adhesion) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                                @if ($esAdministrador)
                                    @if ($modificable)
                                        <a href="{{ route('adhesiones.edit', $adhesion) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                                        <form method="POST" action="{{ route('adhesiones.destroy', $adhesion) }}" class="d-inline"
                                            onsubmit="return confirm('¿Eliminar esta adhesión y todas sus unidades?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                        </form>
                                    @else
                                        <span class="badge text-bg-warning" title="Tiene unidades que ya no están disponibles.">No modificable</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $adhesiones->links() }}
    @endif
@endsection
