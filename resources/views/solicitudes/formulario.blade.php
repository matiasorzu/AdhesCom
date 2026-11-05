@extends('layouts.app')

@section('titulo', 'Solicitar una organización')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <h1 class="h3">Solicitar una organización</h1>
            <p class="text-muted">Completá los datos. La solicitud queda pendiente hasta que la revise el administrador de la plataforma.</p>

            <form method="POST" action="{{ route('solicitudes.enviar') }}" enctype="multipart/form-data" class="card shadow-sm">
                @csrf
                <div class="card-body">
                    <div class="mb-3">
                        <label for="organizacion_nombre" class="form-label">Nombre de la organización</label>
                        <input type="text" class="form-control @error('organizacion_nombre') is-invalid @enderror" id="organizacion_nombre"
                            name="organizacion_nombre" value="{{ old('organizacion_nombre') }}" maxlength="255" required autofocus>
                        @error('organizacion_nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <h2 class="h6 mt-4">Tus datos</h2>

                    <div class="mb-3">
                        <label for="solicitante_nombre" class="form-label">Nombre y apellido</label>
                        <input type="text" class="form-control @error('solicitante_nombre') is-invalid @enderror" id="solicitante_nombre"
                            name="solicitante_nombre" value="{{ old('solicitante_nombre') }}" maxlength="255" autocomplete="name" required>
                        @error('solicitante_nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="solicitante_correo" class="form-label">Correo</label>
                        <input type="email" class="form-control @error('solicitante_correo') is-invalid @enderror" id="solicitante_correo"
                            name="solicitante_correo" value="{{ old('solicitante_correo') }}" maxlength="255" autocomplete="email" required>
                        <div class="form-text">Si la solicitud es aprobada, a este correo llegan los datos para iniciar sesión.</div>
                        @error('solicitante_correo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="solicitante_telefono" class="form-label">Teléfono</label>
                        <input type="tel" class="form-control @error('solicitante_telefono') is-invalid @enderror" id="solicitante_telefono"
                            name="solicitante_telefono" value="{{ old('solicitante_telefono') }}" maxlength="30" autocomplete="tel" required>
                        @error('solicitante_telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nota" class="form-label">Nota de la organización</label>
                        <input type="file" class="form-control @error('nota') is-invalid @enderror" id="nota" name="nota"
                            accept="image/jpeg,image/png,application/pdf" required>
                        <div class="form-text">Foto o PDF de la nota validada por el ente regulador (JPG, PNG o PDF, hasta 5 MB). Se revisa antes de aprobar la solicitud.</div>
                        @error('nota') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        {{-- El navegador no conserva el archivo al volver con errores. --}}
                        @if ($errors->any() && ! $errors->has('nota'))
                            <div class="form-text text-danger">Volvé a adjuntar la nota.</div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Enviar solicitud</button>
                </div>
            </form>
        </div>
    </div>
@endsection
