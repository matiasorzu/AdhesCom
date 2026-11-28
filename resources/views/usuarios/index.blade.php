@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('contenido')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Usuarios de la organización</h1>
        <a href="{{ route('usuarios.crear') }}" class="btn btn-primary">Crear usuario</a>
    </div>

    @if (session('aviso'))
        <div class="alert alert-warning" role="alert">{{ session('aviso') }}</div>
    @endif

    @if (session('correo_fallido'))
        <div class="alert alert-danger" role="alert">
            <h2 class="h6 alert-heading">El correo no se envió</h2>
            <p class="mb-0">{{ session('correo_fallido') }}</p>
        </div>
    @endif

    @if ($usuarios->isEmpty())
        <p class="text-muted">Todavía no hay tesoreros ni encargados de retiro.</p>
    @else
        <div class="table-responsive tarjeta">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th class="d-none d-md-table-cell">Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr>
                            <td class="text-break">
                                {{ $usuario->name }}
                                <div class="small text-muted d-md-none">{{ $usuario->email }}</div>
                            </td>
                            <td class="d-none d-md-table-cell text-break">{{ $usuario->email }}</td>
                            <td>{{ $usuario->rol->etiqueta() }}</td>
                            <td>
                                <span class="badge text-bg-{{ $usuario->activo ? 'success' : 'secondary' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap justify-content-end gap-2">
                                    @if ($usuario->activo)
                                        <form method="POST" action="{{ route('usuarios.desactivar', $usuario) }}" class="m-0"
                                            onsubmit="return confirm(@js("¿Desactivar a {$usuario->name}? No va a poder iniciar sesión y, si tiene la sesión abierta, se le va a cerrar."))">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Desactivar</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}" class="m-0"
                                            onsubmit="return confirm(@js("¿Reactivar a {$usuario->name}? Va a poder iniciar sesión de nuevo."))">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Reactivar</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('usuarios.reenviar', $usuario) }}" class="m-0"
                                        onsubmit="return confirm(@js("¿Reenviar las credenciales a {$usuario->email}? Se va a generar una nueva contraseña provisoria y la anterior dejará de funcionar."))">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Reenviar credenciales</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
