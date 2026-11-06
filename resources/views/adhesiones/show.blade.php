@extends('layouts.app')

@section('titulo', 'Adhesión')

@php($modificable = $adhesion->puedeModificarse())

@section('contenido')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">{{ $adhesion->motivo }}</h1>
        <a href="{{ route('adhesiones.index') }}" class="btn btn-outline-secondary">Volver al listado</a>
    </div>

    @unless ($modificable)
        <div class="alert alert-warning">
            Esta adhesión tiene unidades que ya no están disponibles, por eso no puede editarse ni eliminarse.
        </div>
    @endunless

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Categoría</dt>
                <dd class="col-sm-8">{{ $adhesion->categoria }}</dd>

                <dt class="col-sm-4">Inicio</dt>
                <dd class="col-sm-8">{{ $adhesion->fecha_inicio->format('d/m/Y H:i') }}</dd>

                <dt class="col-sm-4">Fin</dt>
                <dd class="col-sm-8">{{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</dd>

                <dt class="col-sm-4">Precio unitario</dt>
                <dd class="col-sm-8">Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}</dd>

                <dt class="col-sm-4">Cantidad de unidades</dt>
                <dd class="col-sm-8 mb-0">{{ $adhesion->cantidad_unidades }}</dd>
            </dl>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h5">Enlaces públicos</h2>
            @foreach (['Compra' => route('publico.adhesion', $adhesion->codigo_publico), 'Avance de la recaudación' => route('publico.avance', $adhesion->codigo_publico)] as $etiqueta => $enlace)
                <label for="enlace-{{ $loop->index }}" class="form-label small mb-1">{{ $etiqueta }}</label>
                <div class="input-group mb-2">
                    <input type="text" class="form-control" id="enlace-{{ $loop->index }}" value="{{ $enlace }}" readonly>
                    <button type="button" class="btn btn-outline-primary" data-copiar="enlace-{{ $loop->index }}">Copiar</button>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-copiar]').forEach((boton) => {
            boton.addEventListener('click', async () => {
                const campo = document.getElementById(boton.dataset.copiar);
                try {
                    await navigator.clipboard.writeText(campo.value);
                } catch {
                    // Sin HTTPS (por ejemplo, por IP en la red local) no hay API del portapapeles.
                    campo.select();
                    document.execCommand('copy');
                }
                boton.textContent = 'Copiado';
                setTimeout(() => { boton.textContent = 'Copiar'; }, 2000);
            });
        });
    </script>

    <h2 class="h5">Unidades por estado</h2>
    <table class="table table-sm bg-white w-auto">
        <tbody>
            @foreach (\App\Enums\EstadoUnidad::cases() as $estado)
                <tr>
                    <th scope="row" class="pe-4"><span class="badge unidad--{{ $estado->value }}">{{ $estado->etiqueta() }}</span></th>
                    <td class="text-end">{{ $totalesPorEstado[$estado->value] ?? 0 }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion)
        <a href="{{ route('adhesiones.unidades', $adhesion) }}" class="btn btn-outline-primary mb-3">Estado de unidades</a>
        <a href="{{ route('bitacora.index', ['adhesion' => $adhesion->id]) }}" class="btn btn-outline-primary mb-3">Historial de esta adhesión</a>
    @endif

    @if (auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion && $modificable)
        <div class="d-flex gap-2">
            <a href="{{ route('adhesiones.edit', $adhesion) }}" class="btn btn-outline-secondary">Editar</a>
            <form method="POST" action="{{ route('adhesiones.destroy', $adhesion) }}"
                onsubmit="return confirm('¿Eliminar esta adhesión y todas sus unidades?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Eliminar</button>
            </form>
        </div>
    @endif
@endsection
