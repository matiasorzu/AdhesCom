<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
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
