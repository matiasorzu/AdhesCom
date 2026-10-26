@extends('layouts.app')

@section('titulo', 'Completar la compra')

@section('contenido')
    <h1 class="h3">{{ $adhesion->motivo }}</h1>

    <div class="alert alert-warning d-flex justify-content-between align-items-center" id="aviso-tiempo">
        <span id="texto-tiempo">Tus unidades están reservadas por</span>
        <strong class="fs-5" id="reloj">--:--</strong>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h6">Resumen</h2>
            <p class="mb-1">
                Unidades:
                @foreach ($reservadas as $unidad)
                    <span class="badge text-bg-primary">{{ $unidad->numero }}</span>
                @endforeach
            </p>
            <p class="mb-1">
                {{ $reservadas->count() }} × Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}
            </p>
            <p class="fs-5 fw-semibold mb-0">
                Total: Gs. {{ number_format($reservadas->count() * $adhesion->precio_unitario, 0, ',', '.') }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('publico.confirmar', $adhesion->codigo_publico) }}" enctype="multipart/form-data"
        class="card shadow-sm" id="form-compra">
        @csrf
        <div class="card-body">
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre y apellido</label>
                <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre"
                    value="{{ old('nombre') }}" maxlength="255" autocomplete="name" required>
            </div>

            <div class="mb-3">
                <label for="telefono" class="form-label">Teléfono</label>
                <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono"
                    value="{{ old('telefono') }}" maxlength="30" autocomplete="tel" required>
            </div>

            <div class="mb-3">
                <label for="correo" class="form-label">Correo</label>
                <input type="email" class="form-control @error('correo') is-invalid @enderror" id="correo" name="correo"
                    value="{{ old('correo') }}" maxlength="255" autocomplete="email" required>
            </div>

            <div class="mb-3">
                <label for="comprobante" class="form-label">Comprobante de transferencia</label>
                <input type="file" class="form-control @error('comprobante') is-invalid @enderror" id="comprobante"
                    name="comprobante" accept=".jpg,.jpeg,.png,.pdf" required>
                <div class="form-text">Imagen JPG o PNG, o PDF. Máximo 5 MB.</div>
            </div>

            <button type="submit" class="btn btn-primary w-100" id="boton-confirmar">Confirmar compra</button>
        </div>
    </form>

    <a href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}" class="btn btn-link mt-2 px-0">Volver a las unidades</a>

    <script>
        (() => {
            // Segundos calculados en el servidor; el reloj del celular no influye.
            let restantes = {{ $segundosRestantes }};
            const reloj = document.getElementById('reloj');
            const mostrar = () => {
                if (restantes <= 0) {
                    clearInterval(intervalo);
                    reloj.textContent = '00:00';
                    document.getElementById('texto-tiempo').textContent = 'Tu reserva venció. Volvé a elegir las unidades.';
                    document.getElementById('aviso-tiempo').classList.replace('alert-warning', 'alert-danger');
                    document.getElementById('boton-confirmar').disabled = true;
                    return;
                }
                const minutos = String(Math.floor(restantes / 60)).padStart(2, '0');
                const segundos = String(restantes % 60).padStart(2, '0');
                reloj.textContent = `${minutos}:${segundos}`;
                restantes--;
            };
            const intervalo = setInterval(mostrar, 1000);
            mostrar();
        })();
    </script>
@endsection
