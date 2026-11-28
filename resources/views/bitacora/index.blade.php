@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
    <h1 class="h3">{{ $titulo }}</h1>

    <form method="GET" action="{{ route($ruta) }}" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-md-6 col-lg-3">
            <label for="accion" class="form-label">Acción</label>
            <select id="accion" name="accion" class="form-select">
                <option value="">Todas las acciones</option>
                @foreach (\App\Enums\AccionBitacora::cases() as $accion)
                    <option value="{{ $accion->value }}" @selected(($filtros['accion'] ?? null) === $accion->value)>{{ $accion->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label for="desde" class="form-label">Desde</label>
            <input type="date" id="desde" name="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label for="hasta" class="form-label">Hasta</label>
            <input type="date" id="hasta" name="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
        </div>
        @if ($adhesiones)
            <div class="col-12 col-md-6 col-lg-3">
                <label for="adhesion" class="form-label">Adhesión</label>
                <select id="adhesion" name="adhesion" class="form-select">
                    <option value="">Todas las adhesiones</option>
                    @foreach ($adhesiones as $adhesion)
                        <option value="{{ $adhesion->id }}" @selected((int) ($filtros['adhesion'] ?? 0) === $adhesion->id)>{{ $adhesion->motivo }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-12 col-md-6 col-lg-2">
            <label for="usuario" class="form-label">Usuario</label>
            <select id="usuario" name="usuario" class="form-select">
                <option value="">Todos los usuarios</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['usuario'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill">Filtrar</button>
            <a href="{{ route($ruta) }}" class="btn btn-outline-secondary flex-fill">Limpiar</a>
        </div>
    </form>

    @if ($registros->isEmpty())
        <p class="text-muted">No hay registros para mostrar.</p>
    @else
        <div class="table-responsive tarjeta">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Fecha y hora</th>
                        <th scope="col">Usuario</th>
                        <th scope="col">Acción</th>
                        <th scope="col" class="d-none d-md-table-cell">Descripción</th>
                        <th scope="col" class="d-none d-md-table-cell">Adhesión</th>
                        <th scope="col"><span class="visually-hidden">Datos</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        <tr>
                            <td class="text-nowrap">{{ $registro->created_at->timezone('America/Asuncion')->format('d/m/Y H:i:s') }}</td>
                            <td>
                                @if ($registro->user)
                                    {{ $registro->user->name }}
                                    <div class="small text-muted">{{ $registro->user->rol->etiqueta() }}</div>
                                @else
                                    Adherente (sin cuenta)
                                @endif
                            </td>
                            <td>
                                {{ $registro->accion->etiqueta() }}
                                <div class="small text-muted d-md-none">
                                    {{ $registro->descripcion }}
                                    @if ($registro->adhesion)
                                        <br>Adhesión: {{ $registro->adhesion->motivo }}
                                    @endif
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $registro->descripcion }}</td>
                            <td class="d-none d-md-table-cell">{{ $registro->adhesion?->motivo }}</td>
                            <td class="text-end">
                                @if ($registro->datos)
                                    <button type="button" class="btn btn-outline-secondary btn-sm text-nowrap"
                                        data-bs-toggle="collapse" data-bs-target="#datos-{{ $registro->id }}"
                                        aria-expanded="false" aria-controls="datos-{{ $registro->id }}">Ver datos</button>
                                @endif
                            </td>
                        </tr>
                        @if ($registro->datos)
                            <tr class="collapse" id="datos-{{ $registro->id }}">
                                <td colspan="6" class="bg-light">
                                    <pre class="mb-0 small text-wrap text-break">{{ json_encode($registro->datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $registros->links() }}
    @endif
@endsection
