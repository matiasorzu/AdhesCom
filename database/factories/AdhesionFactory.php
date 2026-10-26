<?php

namespace Database\Factories;

use App\Models\Adhesion;
use App\Models\Organizacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Adhesion>
 */
class AdhesionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = fake()->dateTimeBetween('now', '+1 month');

        return [
            'organizacion_id' => Organizacion::factory(),
            'motivo' => fake()->sentence(4),
            'categoria' => fake()->word(),
            'fecha_inicio' => $inicio,
            'fecha_fin' => fake()->dateTimeBetween($inicio, '+3 months'),
            'precio_unitario' => fake()->numberBetween(1, 20) * 5000,
            'cantidad_unidades' => fake()->numberBetween(1, 300),
        ];
    }
}
