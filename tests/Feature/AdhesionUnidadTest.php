<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Models\Adhesion;
use App\Models\Unidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdhesionUnidadTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_adhesion_tiene_unidades_y_la_unidad_pertenece_a_su_adhesion(): void
    {
        $adhesion = Adhesion::factory()->create();
        $unidad = Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => 1]);

        $this->assertTrue($unidad->adhesion->is($adhesion));
        $this->assertTrue($adhesion->unidades->first()->is($unidad));
        $this->assertSame($adhesion->organizacion_id, $unidad->organizacion_id);
    }

    public function test_una_unidad_nueva_queda_disponible(): void
    {
        $adhesion = Adhesion::factory()->create();
        $unidad = Unidad::create([
            'organizacion_id' => $adhesion->organizacion_id,
            'adhesion_id' => $adhesion->id,
            'numero' => 1,
        ]);

        $this->assertSame(EstadoUnidad::Disponible, $unidad->fresh()->estado);
    }

    public function test_los_casts_de_la_adhesion_devuelven_fechas_y_enteros(): void
    {
        $adhesion = Adhesion::factory()->create(['precio_unitario' => 10000])->fresh();

        $this->assertInstanceOf(\DateTimeInterface::class, $adhesion->fecha_inicio);
        $this->assertInstanceOf(\DateTimeInterface::class, $adhesion->fecha_fin);
        $this->assertSame(10000, $adhesion->precio_unitario);
    }

    public function test_el_numero_no_se_repite_dentro_de_una_adhesion(): void
    {
        $adhesion = Adhesion::factory()->create();
        Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => 1]);

        $this->expectException(QueryException::class);
        Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => 1]);
    }

    public function test_el_mismo_numero_puede_existir_en_otra_adhesion(): void
    {
        Unidad::factory()->create(['adhesion_id' => Adhesion::factory(), 'numero' => 1]);
        Unidad::factory()->create(['adhesion_id' => Adhesion::factory(), 'numero' => 1]);

        $this->assertSame(2, Unidad::where('numero', 1)->count());
    }
}
