<?php

namespace Database\Factories;

use App\Models\SolicitudOrganizacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolicitudOrganizacion>
 */
class SolicitudOrganizacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organizacion_nombre' => fake()->unique()->company(),
            'solicitante_nombre' => fake()->name(),
            'solicitante_correo' => fake()->unique()->safeEmail(),
            'solicitante_telefono' => fake()->numerify('09########'),
            'estado' => 'pendiente',
        ];
    }
}
