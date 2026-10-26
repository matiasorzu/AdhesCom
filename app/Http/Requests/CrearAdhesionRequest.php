<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrearAdhesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:255'],
            'categoria' => ['required', Rule::in(config('adhesiones.categorias'))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'precio_unitario' => ['required', 'integer', 'min:1'],
            'cantidad_unidades' => ['required', 'integer', 'between:1,300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo es obligatorio.',
            'motivo.max' => 'El motivo no puede superar los 255 caracteres.',
            'categoria.required' => 'La categoría es obligatoria.',
            'categoria.in' => 'La categoría seleccionada no es válida.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'La fecha de inicio no es válida.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date' => 'La fecha de fin no es válida.',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
            'precio_unitario.required' => 'El precio unitario es obligatorio.',
            'precio_unitario.integer' => 'El precio unitario debe ser un número entero, sin decimales.',
            'precio_unitario.min' => 'El precio unitario debe ser mayor a 0.',
            'cantidad_unidades.required' => 'La cantidad de unidades es obligatoria.',
            'cantidad_unidades.integer' => 'La cantidad de unidades debe ser un número entero.',
            'cantidad_unidades.between' => 'La cantidad de unidades debe estar entre 1 y 300.',
        ];
    }
}
