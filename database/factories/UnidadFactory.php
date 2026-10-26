<?php

namespace Database\Factories;

use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unidad>
 */
class UnidadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'adhesion_id' => Adhesion::factory(),
            // La unidad pertenece a la misma organización que su adhesión.
            'organizacion_id' => fn (array $atributos) => Adhesion::withoutGlobalScopes()->find($atributos['adhesion_id'])->organizacion_id,
            'numero' => fake()->unique()->numberBetween(1, 300),
            'estado' => 'disponible',
        ];
    }
}
