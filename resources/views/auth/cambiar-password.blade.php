@extends('layouts.app')

@section('titulo', 'Cambiar contraseña')

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 mb-3">Cambiar contraseña</h1>

                    @if (auth()->user()->debe_cambiar_password)
                        <div class="alert alert-warning">Estás usando una contraseña provisoria. Para continuar, elegí una nueva.</div>
                    @endif

                    <form method="POST" action="{{ route('password.actualizar') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="password_actual" class="form-label">Contraseña actual</label>
                            <input type="password" id="password_actual" name="password_actual"
                                class="form-control @error('password_actual') is-invalid @enderror"
                                required autofocus autocomplete="current-password">
                            @error('password_actual') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva contraseña</label>
                            <input type="password" id="password" name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                required minlength="8" autocomplete="new-password">
                            <div class="form-text">Al menos 8 caracteres, distinta de la actual.</div>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirmá la nueva contraseña</label>
                            <input type="password" id="password_confirmation" name="password_confirmation"
                                class="form-control" required minlength="8" autocomplete="new-password">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Cambiar contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
