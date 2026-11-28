@extends('layouts.app')

@section('titulo', 'Adhesión')

@php
    $modificable = $adhesion->puedeModificarse();
    $esAdministrador = auth()->user()->rol === \App\Enums\Rol::AdministradorOrganizacion;
@endphp

@section('contenido')
    <nav aria-label="Ruta de navegación">
        <ol class="breadcrumb small mb-3">
            <li class="breadcrumb-item"><a href="{{ route('panel') }}">Panel</a></li>
            <li class="breadcrumb-item"><a href="{{ route('adhesiones.index') }}">Adhesiones</a></li>
            <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $adhesion->motivo }}</li>
        </ol>
    </nav>

    <section class="tarjeta p-3 p-lg-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="h3 mb-0">{{ $adhesion->motivo }}</h1>
                    @if ($modificable)
                        <span class="badge badge-editable">Editable</span>
                    @else
                        <span class="badge badge-bloqueada">Bloqueada</span>
                    @endif
                </div>
                <p class="text-secondary mb-0">
                    {{ $adhesion->categoria }}
                    · {{ $adhesion->fecha_inicio->format('d/m/Y H:i') }} al {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}
                    · Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }} por unidad
                    · {{ $adhesion->cantidad_unidades }} unidades
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                {{-- Fuera del bloque del administrador: el tesorero también ve el reporte final. --}}
                @if ($adhesion->estaFinalizada())
                    <a href="{{ route('adhesiones.reporte-final', $adhesion) }}" class="btn btn-primary">Reporte final</a>
                @endif

                @if ($esAdministrador)
                    <a href="{{ route('adhesiones.unidades', $adhesion) }}" class="btn {{ $adhesion->estaFinalizada() ? 'btn-outline-primary' : 'btn-primary' }}">Estado de unidades</a>
                    <a href="{{ route('bitacora.index', ['adhesion' => $adhesion->id]) }}" class="btn btn-outline-primary">Historial de esta adhesión</a>
                    @if ($modificable)
                        <a href="{{ route('adhesiones.edit', $adhesion) }}" class="btn btn-outline-secondary">Editar</a>
                        <form method="POST" action="{{ route('adhesiones.destroy', $adhesion) }}" class="m-0"
                            onsubmit="return confirm('¿Eliminar esta adhesión y todas sus unidades?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">Eliminar</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        @unless ($modificable)
            <p class="small text-secondary border-top pt-3 mt-3 mb-0">
                Esta adhesión tiene unidades que ya no están disponibles, por eso no puede editarse ni eliminarse.
            </p>
        @endunless
    </section>

    <h2 class="visually-hidden">Unidades por estado</h2>
    <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-5 g-3 mb-3">
        @foreach (\App\Enums\EstadoUnidad::cases() as $estado)
            <div class="col">
                <div class="tarjeta p-3 h-100">
                    <div class="dato-titulo d-flex align-items-center gap-2">
                        <span class="punto unidad--{{ $estado->value }}" aria-hidden="true"></span>{{ $estado->etiqueta() }}
                    </div>
                    <div class="dato-valor mt-1">{{ $totalesPorEstado[$estado->value] ?? 0 }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <section class="tarjeta p-3 p-lg-4">
        <h2 class="h5">Enlaces públicos</h2>
        @foreach (['Compra' => route('publico.adhesion', $adhesion->codigo_publico), 'Avance de la recaudación' => route('publico.avance', $adhesion->codigo_publico)] as $etiqueta => $enlace)
            <label for="enlace-{{ $loop->index }}" class="form-label small mb-1">{{ $etiqueta }}</label>
            <div class="input-group mb-2">
                <input type="text" class="form-control" id="enlace-{{ $loop->index }}" value="{{ $enlace }}" readonly>
                <button type="button" class="btn btn-outline-primary" data-copiar="enlace-{{ $loop->index }}">Copiar</button>
            </div>
        @endforeach
    </section>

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
@endsection
