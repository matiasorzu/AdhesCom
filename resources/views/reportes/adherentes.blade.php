@extends('layouts.app')

@section('titulo', 'Reporte por adherente')

@php($guaranies = fn (int $monto) => 'Gs. '.number_format($monto, 0, ',', '.'))

@section('contenido')
    <h1 class="h3">Reporte por adherente</h1>

    <div class="alert alert-secondary" role="note">
        El agrupamiento es informativo: reúne las compras cuyo nombre, teléfono y correo coinciden
        (sin distinguir mayúsculas ni espacios, y comparando solo los dígitos del teléfono).
        No incluye compras anuladas ni limita las compras.
    </div>

    @if ($aviso)
        <div class="alert alert-warning" role="alert">{{ $aviso }}</div>
    @endif

    <form method="GET" action="{{ route('reportes.adherentes') }}" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-sm-8 col-md-6">
            <label for="adhesion" class="form-label">Adhesión</label>
            <select id="adhesion" name="adhesion" class="form-select">
                <option value="">Todas las adhesiones</option>
                @foreach ($adhesiones as $adhesion)
                    <option value="{{ $adhesion->id }}" @selected($adhesionId === $adhesion->id)>{{ $adhesion->motivo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-sm-4 col-md-auto">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </form>

    @if ($aportes->isEmpty())
        <p class="text-muted">Todavía no hay compras para mostrar.</p>
    @else
        <div class="table-responsive tarjeta">
            <table class="table tabla-tarjeta align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col" class="d-none d-md-table-cell">Teléfono</th>
                        <th scope="col" class="d-none d-md-table-cell">Correo</th>
                        <th scope="col" class="text-end">Compras</th>
                        <th scope="col" class="text-end">Unidades</th>
                        <th scope="col" class="text-end">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($aportes as $fila)
                        <tr>
                            <td class="text-break">
                                {{ \Illuminate\Support\Str::title($fila['nombre']) }}
                                <div class="small text-muted d-md-none">{{ $fila['telefono'] }}<br>{{ $fila['correo'] }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $fila['telefono'] }}</td>
                            <td class="d-none d-md-table-cell text-break">{{ $fila['correo'] }}</td>
                            <td class="text-end">{{ $fila['compras'] }}</td>
                            <td class="text-end">{{ $fila['unidades'] }}</td>
                            <td class="text-end text-nowrap">{{ $guaranies($fila['monto']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-semibold">
                        <th scope="row">Total general</th>
                        <td class="d-none d-md-table-cell"></td>
                        <td class="d-none d-md-table-cell"></td>
                        <td class="text-end">{{ $aportes->sum('compras') }}</td>
                        <td class="text-end">{{ $aportes->sum('unidades') }}</td>
                        <td class="text-end text-nowrap">{{ $guaranies($aportes->sum('monto')) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
@endsection
