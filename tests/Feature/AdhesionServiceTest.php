<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Exceptions\AdhesionBloqueadaException;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\AdhesionService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AdhesionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_la_adhesion_con_sus_unidades_numeradas_y_disponibles(): void
    {
        $usuario = $this->tesorero();
        $this->actingAs($usuario);

        $adhesion = app(AdhesionService::class)->crear($this->datos(['cantidad_unidades' => 300]));

        $unidades = $adhesion->unidades()->orderBy('numero')->get();
        $this->assertCount(300, $unidades);
        $this->assertSame(range(1, 300), $unidades->pluck('numero')->all());
        $this->assertTrue($unidades->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Disponible
            && $u->organizacion_id === $usuario->organizacion_id
            && $u->created_by === $usuario->id
            && $u->updated_by === $usuario->id
            && $u->created_at !== null
            && $u->updated_at !== null));
    }

    public function test_si_falla_la_insercion_de_unidades_no_queda_la_adhesion(): void
    {
        $this->actingAs($this->tesorero());

        DB::listen(function (QueryExecuted $consulta) {
            if (str_starts_with($consulta->sql, 'insert into `unidades`')) {
                throw new RuntimeException('Falla simulada');
            }
        });

        try {
            app(AdhesionService::class)->crear($this->datos());
            $this->fail('Se esperaba la excepción');
        } catch (RuntimeException $e) {
            $this->assertSame('Falla simulada', $e->getMessage());
        }

        $this->assertSame(0, Adhesion::withTrashed()->count());
        $this->assertSame(0, Unidad::withTrashed()->count());
    }

    public function test_puede_modificarse_solo_si_todas_las_unidades_estan_disponibles(): void
    {
        $this->actingAs($this->tesorero());
        $adhesion = app(AdhesionService::class)->crear($this->datos());

        $this->assertTrue($adhesion->puedeModificarse());

        $adhesion->unidades()->where('numero', 3)->update(['estado' => EstadoUnidad::Vendida->value]);

        $this->assertFalse($adhesion->puedeModificarse());
    }

    public function test_actualizar_sin_cambiar_la_cantidad_conserva_las_unidades(): void
    {
        $this->actingAs($this->tesorero());
        $servicio = app(AdhesionService::class);
        $adhesion = $servicio->crear($this->datos());
        $ids = $adhesion->unidades()->pluck('id')->all();

        $servicio->actualizar($adhesion, ['motivo' => 'Fiesta patronal']);

        $this->assertSame('Fiesta patronal', $adhesion->fresh()->motivo);
        $this->assertSame($ids, $adhesion->unidades()->pluck('id')->all());
    }

    public function test_actualizar_la_cantidad_regenera_las_unidades(): void
    {
        $this->actingAs($this->tesorero());
        $servicio = app(AdhesionService::class);
        $adhesion = $servicio->crear($this->datos(['cantidad_unidades' => 5]));

        $servicio->actualizar($adhesion, ['cantidad_unidades' => 8]);

        $this->assertSame(range(1, 8), $adhesion->unidades()->orderBy('numero')->pluck('numero')->all());
        $this->assertSame(8, Unidad::withTrashed()->count());
    }

    public function test_actualizar_una_adhesion_bloqueada_lanza_excepcion_y_no_cambia_nada(): void
    {
        $this->actingAs($this->tesorero());
        $servicio = app(AdhesionService::class);
        $adhesion = $servicio->crear($this->datos());
        $adhesion->unidades()->where('numero', 1)->update(['estado' => EstadoUnidad::Reservada->value]);

        try {
            $servicio->actualizar($adhesion, ['motivo' => 'Otro', 'cantidad_unidades' => 2]);
            $this->fail('Se esperaba AdhesionBloqueadaException');
        } catch (AdhesionBloqueadaException) {
        }

        $this->assertSame('Viaje de estudios', $adhesion->fresh()->motivo);
        $this->assertSame(5, $adhesion->unidades()->count());
    }

    public function test_eliminar_aplica_soft_delete_a_la_adhesion_y_sus_unidades(): void
    {
        $this->actingAs($this->tesorero());
        $servicio = app(AdhesionService::class);
        $adhesion = $servicio->crear($this->datos());

        $servicio->eliminar($adhesion);

        $this->assertSoftDeleted($adhesion);
        $this->assertSame(0, Unidad::count());
        $this->assertSame(5, Unidad::onlyTrashed()->count());
    }

    public function test_eliminar_una_adhesion_bloqueada_lanza_excepcion_y_no_borra_nada(): void
    {
        $this->actingAs($this->tesorero());
        $servicio = app(AdhesionService::class);
        $adhesion = $servicio->crear($this->datos());
        $adhesion->unidades()->where('numero', 2)->update(['estado' => EstadoUnidad::Retirada->value]);

        $this->expectException(AdhesionBloqueadaException::class);

        try {
            $servicio->eliminar($adhesion);
        } finally {
            $this->assertNotSoftDeleted($adhesion);
            $this->assertSame(5, Unidad::count());
        }
    }

    private function tesorero(): User
    {
        return User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'motivo' => 'Viaje de estudios',
            'categoria' => 'general',
            'fecha_inicio' => now(),
            'fecha_fin' => now()->addMonth(),
            'precio_unitario' => 10000,
            'cantidad_unidades' => 5,
        ], $cambios);
    }
}
