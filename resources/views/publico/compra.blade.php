@extends('layouts.app')

@section('titulo', 'Tu compra')

@section('contenido')
    <div class="text-center">
        <h1 class="h3">{{ $adhesion->motivo }}</h1>
        <p class="text-muted">Mostrá este QR al retirar. Sirve una sola vez y para todas las unidades de esta compra.</p>

        <div class="d-inline-block bg-white p-2 border rounded mb-3 qr">
            {!! $svg !!}
        </div>

        <p class="mb-1">
            Unidades:
            @foreach ($numeros as $numero)
                <span class="badge text-bg-primary">{{ $numero }}</span>
            @endforeach
        </p>
        <p class="text-muted small">Confirmada el {{ $compra->confirmada_en->format('d/m/Y H:i') }}</p>

        <a class="btn btn-primary" download="qr-compra-{{ $adhesion->codigo_publico }}.svg"
            href="data:image/svg+xml;base64,{{ base64_encode($svg) }}">Descargar QR</a>
    </div>

    {{-- El comprador no tiene cuenta ni recibe correo: este enlace es su único acceso al QR. --}}
    <div class="row justify-content-center mt-4">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="alert alert-warning" role="note">
                <p class="fw-semibold mb-1">Guardá este enlace antes de cerrar la página</p>
                <p class="mb-0">Es la única forma de volver a ver tu QR. Copialo o descargá el QR.</p>
            </div>

            <label for="enlace-compra" class="form-label small mb-1">Enlace de tu compra</label>
            <div class="input-group">
                <input type="text" class="form-control" id="enlace-compra" value="{{ route('publico.compra', $compra->codigo_qr) }}" readonly>
                <button type="button" class="btn btn-outline-primary" id="boton-copiar-enlace">Copiar</button>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('boton-copiar-enlace').addEventListener('click', async (evento) => {
            const boton = evento.currentTarget;
            const campo = document.getElementById('enlace-compra');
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
    </script>

    <style>
        /* El SVG trae 300 px fijos; en pantallas angostas se achica sin deformarse. */
        .qr svg { display: block; max-width: 100%; height: auto; }
    </style>
@endsection
