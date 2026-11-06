@extends('layouts.app')

@php($editando = $adhesion->exists)

@section('titulo', $editando ? 'Editar adhesión' : 'Nueva adhesión')

@section('contenido')
    <h1 class="h3 mb-3">{{ $editando ? 'Editar adhesión' : 'Nueva adhesión' }}</h1>

    @if ($editando)
        <div class="alert alert-secondary">Si cambiás la cantidad de unidades, se vuelven a generar todas las unidades desde el número 1.</div>
    @endif

    <form method="POST" action="{{ $editando ? route('adhesiones.update', $adhesion) : route('adhesiones.store') }}"
        class="card card-body shadow-sm" novalidate>
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="mb-3">
            <label for="motivo" class="form-label">Motivo</label>
            <input type="text" id="motivo" name="motivo" maxlength="255" required
                value="{{ old('motivo', $adhesion->motivo) }}"
                class="form-control @error('motivo') is-invalid @enderror">
            @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label for="categoria" class="form-label">Categoría</label>
            <select id="categoria" name="categoria" required class="form-select @error('categoria') is-invalid @enderror">
                <option value="">Seleccioná una categoría</option>
                @foreach (config('adhesiones.categorias') as $categoria)
                    <option value="{{ $categoria }}" @selected(old('categoria', $adhesion->categoria) === $categoria)>{{ $categoria }}</option>
                @endforeach
            </select>
            @error('categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="fecha_inicio" class="form-label">Fecha de inicio</label>
                <input type="datetime-local" id="fecha_inicio" name="fecha_inicio" required
                    value="{{ old('fecha_inicio', $adhesion->fecha_inicio?->format('Y-m-d\TH:i')) }}"
                    class="form-control @error('fecha_inicio') is-invalid @enderror">
                @error('fecha_inicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label for="fecha_fin" class="form-label">Fecha de fin</label>
                <input type="datetime-local" id="fecha_fin" name="fecha_fin" required
                    value="{{ old('fecha_fin', $adhesion->fecha_fin?->format('Y-m-d\TH:i')) }}"
                    class="form-control @error('fecha_fin') is-invalid @enderror">
                @error('fecha_fin') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="precio_unitario" class="form-label">Precio unitario (guaraníes)</label>
                <input type="number" id="precio_unitario" name="precio_unitario" min="1" step="1" required
                    value="{{ old('precio_unitario', $adhesion->precio_unitario) }}"
                    class="form-control @error('precio_unitario') is-invalid @enderror">
                @error('precio_unitario') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6 mb-3">
                <label for="cantidad_unidades" class="form-label">Cantidad de unidades</label>
                <input type="number" id="cantidad_unidades" name="cantidad_unidades" min="1" max="300" step="1" required
                    value="{{ old('cantidad_unidades', $adhesion->cantidad_unidades) }}"
                    class="form-control @error('cantidad_unidades') is-invalid @enderror">
                <div class="form-text">Entre 1 y 300.</div>
                @error('cantidad_unidades') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">{{ $editando ? 'Guardar cambios' : 'Crear adhesión' }}</button>
            <a href="{{ $editando ? route('adhesiones.show', $adhesion) : route('adhesiones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
