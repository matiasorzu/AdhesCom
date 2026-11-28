@extends('layouts.app')

@section('titulo', $adhesion->motivo)

@php
    $vigente = $adhesion->estaVigente();
    $maximo = config('adhesiones.max_unidades_por_compra');
    $elegidas = array_map('intval', (array) old('numeros', []));
@endphp

@section('contenido')
    <h1 class="h3">{{ $adhesion->motivo }}</h1>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-5 col-sm-4">Desde</dt>
                <dd class="col-7 col-sm-8">{{ $adhesion->fecha_inicio->format('d/m/Y H:i') }}</dd>

                <dt class="col-5 col-sm-4">Hasta</dt>
                <dd class="col-7 col-sm-8">{{ $adhesion->fecha_fin->format('d/m/Y H:i') }}</dd>

                <dt class="col-5 col-sm-4">Precio por unidad</dt>
                <dd class="col-7 col-sm-8 mb-0">Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}</dd>
            </dl>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            @include('publico._progreso')
            <a href="{{ route('publico.avance', $adhesion->codigo_publico) }}" class="d-inline-block mt-2">Ver avance de la recaudación</a>
        </div>
    </div>

    @unless ($vigente)
        <div class="alert alert-secondary">
            Esta adhesión no está abierta en este momento. Se puede participar del
            {{ $adhesion->fecha_inicio->format('d/m/Y H:i') }} al {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}.
        </div>
    @endunless

    <form method="POST" action="{{ route('publico.reservar', $adhesion->codigo_publico) }}" id="form-seleccion">
        @csrf

        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Unidades</h2>
            {{-- Cada muestra copia el aspecto real del botón: borde verde, verde relleno y gris. --}}
            <div class="small d-flex flex-wrap justify-content-end gap-1">
                <span class="badge border border-success text-success">Disponible</span>
                @if ($vigente)
                    <span class="badge text-bg-success">Elegida</span>
                @endif
                <span class="badge text-bg-secondary">Ocupada</span>
            </div>
        </div>

        @if ($vigente)
            <p class="text-muted small">Tocá de 1 a {{ $maximo }} unidades disponibles.</p>
        @endif

        <div class="d-flex flex-wrap gap-2 mb-4">
            @foreach ($unidades as $unidad)
                @if ($unidad->estaLibre())
                    <input type="checkbox" class="btn-check" name="numeros[]" value="{{ $unidad->numero }}"
                        id="unidad-{{ $unidad->numero }}" autocomplete="off"
                        @checked(in_array($unidad->numero, $elegidas, true)) @disabled(! $vigente)>
                    <label class="btn btn-outline-success unidad" for="unidad-{{ $unidad->numero }}">{{ $unidad->numero }}</label>
                @else
                    <span class="btn btn-secondary disabled unidad" aria-label="Unidad {{ $unidad->numero }} ocupada">{{ $unidad->numero }}</span>
                @endif
            @endforeach
        </div>

        @if ($vigente)
            {{-- Barra fija abajo: en el celular queda a mano mientras se recorre la grilla. --}}
            <div class="position-sticky bottom-0 bg-white border rounded shadow-sm p-3 d-flex justify-content-between align-items-center gap-2">
                <div>
                    <div class="small text-muted"><span id="cantidad">0</span> de {{ $maximo }} unidades</div>
                    <div class="fw-semibold">Total: Gs. <span id="total">0</span></div>
                </div>
                <button type="submit" class="btn btn-primary" id="boton-reservar" disabled>Continuar</button>
            </div>
        @endif
    </form>

    <style>
        .unidad { min-width: 3.25rem; }
    </style>

    @if ($vigente)
        <script>
            (() => {
                const maximo = {{ $maximo }};
                const precio = {{ $adhesion->precio_unitario }};
                const casillas = [...document.querySelectorAll('#form-seleccion input[name="numeros[]"]')];
                const actualizar = () => {
                    const marcadas = casillas.filter((c) => c.checked).length;
                    // Al llegar al máximo se bloquean las demás; el servidor igual lo valida.
                    casillas.forEach((c) => { c.disabled = !c.checked && marcadas >= maximo; });
                    document.getElementById('cantidad').textContent = marcadas;
                    document.getElementById('total').textContent = (marcadas * precio).toLocaleString('es-PY');
                    document.getElementById('boton-reservar').disabled = marcadas === 0;
                };
                casillas.forEach((c) => c.addEventListener('change', actualizar));
                actualizar();
            })();
        </script>
    @endif
@endsection
