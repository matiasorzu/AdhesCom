@extends('layouts.app')

@section('titulo', 'Crear usuario')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <h1 class="h3">Crear usuario</h1>
            <p class="text-muted">El usuario recibe por correo una contraseña provisoria y debe cambiarla al iniciar sesión.</p>

            <form method="POST" action="{{ route('usuarios.guardar') }}" class="card shadow-sm">
                @csrf
                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre y apellido</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                            name="name" value="{{ old('name') }}" maxlength="255" required autofocus>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                            name="email" value="{{ old('email') }}" maxlength="255" required>
                        <div class="form-text">A este correo llegan los datos para iniciar sesión.</div>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="rol" class="form-label">Rol</label>
                        <select class="form-select @error('rol') is-invalid @enderror" id="rol" name="rol" required>
                            <option value="" disabled @selected(! old('rol'))>Elegí un rol</option>
                            @foreach ([\App\Enums\Rol::Tesorero, \App\Enums\Rol::EncargadoRetiro] as $rol)
                                <option value="{{ $rol->value }}" @selected(old('rol') === $rol->value)>{{ $rol->etiqueta() }}</option>
                            @endforeach
                        </select>
                        @error('rol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex flex-column flex-sm-row gap-2">
                        <button type="submit" class="btn btn-primary">Crear usuario</button>
                        <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
