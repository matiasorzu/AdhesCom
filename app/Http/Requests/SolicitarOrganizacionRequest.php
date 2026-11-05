<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolicitarOrganizacionRequest extends FormRequest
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
            'organizacion_nombre' => ['required', 'string', 'max:255'],
            'solicitante_nombre' => ['required', 'string', 'max:255'],
            'solicitante_correo' => ['required', 'email', 'max:255'],
            'solicitante_telefono' => ['required', 'string', 'max:30'],
            // 5 MB = 5120 KB, igual que el comprobante de compra.
            'nota' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'organizacion_nombre.required' => 'El nombre de la organización es obligatorio.',
            'organizacion_nombre.max' => 'El nombre de la organización no puede superar los 255 caracteres.',
            'solicitante_nombre.required' => 'Tu nombre es obligatorio.',
            'solicitante_nombre.max' => 'Tu nombre no puede superar los 255 caracteres.',
            'solicitante_correo.required' => 'El correo es obligatorio.',
            'solicitante_correo.email' => 'El correo no es válido.',
            'solicitante_correo.max' => 'El correo no puede superar los 255 caracteres.',
            'solicitante_telefono.required' => 'El teléfono es obligatorio.',
            'solicitante_telefono.max' => 'El teléfono no puede superar los 30 caracteres.',
            'nota.required' => 'Adjuntá la nota de la organización.',
            'nota.file' => 'La nota no se pudo subir. Intentá de nuevo.',
            'nota.mimes' => 'La nota debe ser una imagen JPG o PNG, o un PDF.',
            'nota.max' => 'La nota no puede superar los 5 MB.',
        ];
    }
}
