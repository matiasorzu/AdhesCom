<?php

namespace App\Http\Requests;

use App\Services\CompraService;
use Illuminate\Foundation\Http\FormRequest;

class AnularCompraRequest extends FormRequest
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
            'motivo' => ['required', 'string', 'max:'.CompraService::MAXIMO_MOTIVO_ANULACION],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribí el motivo de la anulación.',
            'motivo.string' => 'El motivo de la anulación no es válido.',
            'motivo.max' => 'El motivo de la anulación puede tener hasta :max caracteres.',
        ];
    }
}
