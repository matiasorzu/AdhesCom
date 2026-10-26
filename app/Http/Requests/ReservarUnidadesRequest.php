<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReservarUnidadesRequest extends FormRequest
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
            'numeros' => ['required', 'array', 'min:1', 'max:'.config('adhesiones.max_unidades_por_compra')],
            'numeros.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maximo = config('adhesiones.max_unidades_por_compra');

        return [
            'numeros.required' => 'Elegí al menos una unidad.',
            'numeros.array' => 'La selección de unidades no es válida.',
            'numeros.min' => 'Elegí al menos una unidad.',
            'numeros.max' => "Podés elegir hasta {$maximo} unidades por compra.",
            'numeros.*.integer' => 'La selección de unidades no es válida.',
            'numeros.*.distinct' => 'Elegiste la misma unidad más de una vez.',
        ];
    }
}
