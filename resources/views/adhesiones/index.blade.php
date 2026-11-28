@extends('layouts.app')

@section('titulo', 'Adhesiones')

@php($esAdministrador = auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion)

@section('contenido')
    <x-encabezado titulo="Adhesiones" subtitulo="Actividades de recaudación de tu organización.">
        @if ($esAdministrador)
            <a href="{{ route('adhesiones.create') }}" class="btn btn-primary">Nueva adhesión</a>
        @endif
    </x-encabezado>

    @if ($adhesiones->isEmpty())
        <div class="tarjeta p-4 text-center text-secondary">Todavía no hay adhesiones.</div>
    @else
        <div class="tarjeta">
            <div class="table-responsive">
                <table class="table tabla-tarjeta align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Adhesión</th>
                            {{-- En pantallas chicas se ocultan; se ven en el detalle. --}}
                            <th scope="col" class="d-none d-md-table-cell">Período</th>
                            <th scope="col" class="text-end">Precio unitario</th>
                            <th scope="col" class="text-end d-none d-md-table-cell">Unidades</th>
                            <th scope="col">Edición</th>
                            <th scope="col"><span class="visually-hidden">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adhesiones as $adhesion)
                            @php($modificable = $adhesion->puedeModificarse())
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $adhesion->motivo }}</div>
                                    <div class="small text-secondary">{{ $adhesion->categoria }}</div>
                                </td>
                                <td class="d-none d-md-table-cell small text-nowrap">
                                    {{ $adhesion->fecha_inicio->format('d/m/Y') }} – {{ $adhesion->fecha_fin->format('d/m/Y') }}
                                </td>
                                <td class="text-end text-nowrap">Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}</td>
                                <td class="text-end d-none d-md-table-cell">{{ $adhesion->cantidad_unidades }}</td>
                                <td>
                                    @if ($modificable)
                                        <span class="badge badge-editable">Editable</span>
                                    @else
                                        <span class="badge badge-bloqueada" title="No modificable: tiene unidades que ya no están disponibles.">Bloqueada</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('adhesiones.show', $adhesion) }}" class="btn btn-sm btn-outline-primary">Ver detalle</a>
                                    @if ($esAdministrador && $modificable)
                                        <a href="{{ route('adhesiones.edit', $adhesion) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                                        <form method="POST" action="{{ route('adhesiones.destroy', $adhesion) }}" class="d-inline"
                                            onsubmit="return confirm('¿Eliminar esta adhesión y todas sus unidades?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $adhesiones->links() }}</div>
    @endif
@endsection
