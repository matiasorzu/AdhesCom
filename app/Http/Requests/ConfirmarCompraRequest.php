<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarCompraRequest extends FormRequest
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
            'nombre' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:30'],
            'correo' => ['required', 'email', 'max:255'],
            // 5 MB = 5120 KB.
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.max' => 'El teléfono no puede superar los 30 caracteres.',
            'correo.required' => 'El correo es obligatorio.',
            'correo.email' => 'El correo no es válido.',
            'correo.max' => 'El correo no puede superar los 255 caracteres.',
            'comprobante.required' => 'Adjuntá el comprobante de la transferencia.',
            'comprobante.file' => 'El comprobante no se pudo subir. Intentá de nuevo.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen JPG o PNG, o un PDF.',
            'comprobante.max' => 'El comprobante no puede superar los 5 MB.',
        ];
    }
}
