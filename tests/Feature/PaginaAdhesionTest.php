<?php

namespace Tests\Feature;

use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pulido de la página pública donde el adherente elige sus unidades.
 */
class PaginaAdhesionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_leyenda_copia_el_aspecto_de_cada_estado_de_la_grilla(): void
    {
        $adhesion = $this->adhesion(Adhesion::factory()->vigente());

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSeeInOrder([
                '<span class="badge border border-success text-success">Disponible</span>',
                '<span class="badge text-bg-success">Elegida</span>',
                '<span class="badge text-bg-secondary">Ocupada</span>',
            ], false)
            ->assertSee('btn btn-outline-success unidad', false);
    }

    public function test_fuera_de_fecha_la_leyenda_no_muestra_elegida(): void
    {
        $adhesion = $this->adhesion(Adhesion::factory()->state([
            'fecha_inicio' => now()->subDays(10),
            'fecha_fin' => now()->subDay(),
        ]));

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSee('Disponible</span>', false)
            ->assertDontSee('Elegida');
    }

    private function adhesion($fabrica): Adhesion
    {
        $adhesion = $fabrica->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'cantidad_unidades' => 2,
        ]);
        foreach ([1, 2] as $numero) {
            Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => $numero]);
        }

        return $adhesion;
    }
}
