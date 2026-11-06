@extends('layouts.app')

@section('titulo', 'Completar la compra')

@section('contenido')
    <div class="compra-publica mx-auto">
    <header class="encabezado-publico mb-3">
        <p class="small mb-1 opacity-75">{{ $adhesion->organizacion->nombre }}</p>
        <h1 class="h4 mb-2">{{ $adhesion->motivo }}</h1>
        <p class="small mb-0">
            Hasta el {{ $adhesion->fecha_fin->format('d/m/Y H:i') }}
            · Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }} por unidad
        </p>
    </header>

    {{-- El script cambia alert-warning por alert-danger al vencer la reserva: el fondo gris se aplica solo mientras está vigente. --}}
    <div class="alert alert-warning aviso-reserva d-flex justify-content-between align-items-center" id="aviso-tiempo">
        <span id="texto-tiempo">Tus unidades están reservadas por</span>
        <strong class="fs-5" id="reloj">--:--</strong>
    </div>

    <section class="tarjeta p-3 mb-3">
        <h2 class="h6 d-flex align-items-center gap-2 mb-3"><span class="paso" aria-hidden="true">1</span> Tus unidades</h2>
        <p class="mb-2">
            @foreach ($reservadas as $unidad)
                <span class="badge text-bg-primary fs-6">{{ $unidad->numero }}</span>
            @endforeach
        </p>
        <p class="small text-secondary mb-1">
            {{ $reservadas->count() }} × Gs. {{ number_format($adhesion->precio_unitario, 0, ',', '.') }}
        </p>
        <p class="fs-5 fw-semibold mb-0">
            Total: Gs. {{ number_format($reservadas->count() * $adhesion->precio_unitario, 0, ',', '.') }}
        </p>
        <p class="small text-secondary mb-0">Es el monto a transferir.</p>
    </section>

    <form method="POST" action="{{ route('publico.confirmar', $adhesion->codigo_publico) }}" enctype="multipart/form-data"
        id="form-compra">
        @csrf
        <section class="tarjeta p-3 mb-3">
            <h2 class="h6 d-flex align-items-center gap-2 mb-3"><span class="paso" aria-hidden="true">2</span> Tus datos</h2>
            <div class="mb-3">
                <label for="nombre" class="form-label">Nombre y apellido</label>
                <input type="text" class="form-control @error('nombre') is-invalid @enderror" id="nombre" name="nombre"
                    value="{{ old('nombre') }}" maxlength="255" autocomplete="name" required>
                @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="telefono" class="form-label">Teléfono</label>
                <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono"
                    value="{{ old('telefono') }}" maxlength="30" autocomplete="tel" required>
                @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-0">
                <label for="correo" class="form-label">Correo</label>
                <input type="email" class="form-control @error('correo') is-invalid @enderror" id="correo" name="correo"
                    value="{{ old('correo') }}" maxlength="255" autocomplete="email" required>
                @error('correo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </section>

        <section class="tarjeta p-3 mb-3">
            <h2 class="h6 d-flex align-items-center gap-2 mb-3"><span class="paso" aria-hidden="true">3</span> Comprobante</h2>
            <div class="zona-carga">
                <label for="comprobante" class="form-label">Comprobante de transferencia</label>
                <input type="file" class="form-control @error('comprobante') is-invalid @enderror" id="comprobante"
                    name="comprobante" accept=".jpg,.jpeg,.png,.pdf" required>
                <div class="form-text">Imagen JPG o PNG, o PDF. Máximo 5 MB.</div>
                @error('comprobante') <div class="invalid-feedback">{{ $message }}</div> @enderror
                {{-- El navegador no conserva un archivo elegido después de recargar la página. --}}
                @if ($errors->any())
                    <div class="form-text text-danger">Volvé a adjuntar el comprobante: se pierde al corregir los datos.</div>
                @endif
            </div>
        </section>

        <button type="submit" class="btn btn-primary btn-lg w-100" id="boton-confirmar">Confirmar compra</button>
    </form>

    <a href="{{ route('publico.adhesion', $adhesion->codigo_publico) }}" class="btn btn-link mt-2 px-0">Volver a las unidades</a>
    </div>

    <div class="modal fade" id="modal-comprobante" tabindex="-1" aria-labelledby="titulo-comprobante" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="titulo-comprobante">Revisá tu comprobante</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <img id="vista-imagen" class="img-fluid border rounded d-none" style="max-height: 50vh" alt="Vista previa del comprobante">
                        <div id="vista-pdf" class="d-none">
                            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="text-danger" viewBox="0 0 16 16" aria-hidden="true">
                                <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5z"/>
                            </svg>
                            <p class="mt-2 mb-0 text-break" id="nombre-pdf"></p>
                        </div>
                    </div>

                    <p class="mb-1">
                        Unidades:
                        @foreach ($reservadas as $unidad)
                            <span class="badge text-bg-primary">{{ $unidad->numero }}</span>
                        @endforeach
                    </p>
                    <p class="fw-semibold">Total: Gs. {{ number_format($reservadas->count() * $adhesion->precio_unitario, 0, ',', '.') }}</p>

                    <p class="fs-5 mb-0">¿La imagen del comprobante es correcta?</p>

                    <div class="alert alert-danger mt-3 mb-0 d-none" id="aviso-vencida-modal" role="alert">
                        Tu reserva venció. Volvé a elegir las unidades.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="boton-cambiar">No, cambiar imagen</button>
                    <button type="button" class="btn btn-primary" id="boton-si">Sí, confirmar compra</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Vista previa del comprobante antes de enviar. Corre después de app.js (módulo), que expone window.bootstrap.
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('form-compra');
            const archivo = document.getElementById('comprobante');
            const imagen = document.getElementById('vista-imagen');
            const elementoModal = document.getElementById('modal-comprobante');
            const modal = new window.bootstrap.Modal(elementoModal);
            let url = null;
            let confirmada = false;
            let volverAlArchivo = false;

            // El navegador ya validó los campos requeridos antes de disparar submit.
            form.addEventListener('submit', (evento) => {
                if (confirmada) {
                    return;
                }

                evento.preventDefault();
                const elegido = archivo.files[0];
                const esImagen = elegido.type.startsWith('image/');

                if (esImagen) {
                    url = URL.createObjectURL(elegido);
                    imagen.src = url;
                } else {
                    document.getElementById('nombre-pdf').textContent = elegido.name;
                }
                imagen.classList.toggle('d-none', ! esImagen);
                document.getElementById('vista-pdf').classList.toggle('d-none', esImagen);

                modal.show();
            });

            document.getElementById('boton-si').addEventListener('click', (evento) => {
                if (document.getElementById('boton-confirmar').disabled) {
                    return;
                }

                evento.currentTarget.disabled = true;
                confirmada = true;
                form.submit();
            });

            document.getElementById('boton-cambiar').addEventListener('click', () => {
                volverAlArchivo = true;
                modal.hide();
            });

            elementoModal.addEventListener('hidden.bs.modal', () => {
                if (url) {
                    URL.revokeObjectURL(url);
                    url = null;
                    imagen.removeAttribute('src');
                }

                if (volverAlArchivo) {
                    volverAlArchivo = false;
                    archivo.focus();
                }
            });
        });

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
                    // Si el modal del comprobante está abierto, tampoco se puede enviar desde ahí.
                    document.getElementById('boton-si').disabled = true;
                    document.getElementById('aviso-vencida-modal').classList.remove('d-none');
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
