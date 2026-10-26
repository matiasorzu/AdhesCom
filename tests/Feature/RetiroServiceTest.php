<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Exceptions\CompraNoRetirableException;
use App\Exceptions\QrInvalidoException;
use App\Exceptions\QrYaUtilizadoException;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\RetiroService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RetiroServiceTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    private User $encargado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->encargado = $this->encargadoDe($this->organizacion);
    }

    public function test_consultar_devuelve_la_compra_con_sus_unidades_sin_modificarla(): void
    {
        $compra = $this->compraVendida($this->organizacion, [2, 5]);
        $this->actingAs($this->encargado);

        $resultado = app(RetiroService::class)->consultar("  {$compra->codigo_qr}  ");

        $this->assertSame($compra->id, $resultado->id);
        $this->assertTrue($resultado->relationLoaded('unidades'));
        $this->assertEqualsCanonicalizing([2, 5], $resultado->unidades->pluck('numero')->all());
        $this->assertFalse($compra->fresh()->estaRetirada());
        $this->assertTrue($this->unidadesDe($compra)->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Vendida));
    }

    public function test_el_codigo_respeta_mayusculas_y_minusculas(): void
    {
        $compra = $this->compraVendida($this->organizacion, [1], 'AbCdEf');
        $this->actingAs($this->encargado);

        $this->expectException(QrInvalidoException::class);

        app(RetiroService::class)->consultar('abcdef');
    }

    public function test_un_codigo_inexistente_y_uno_de_otra_organizacion_dan_el_mismo_error(): void
    {
        $ajena = $this->compraVendida(Organizacion::factory()->create(['estado' => 'aprobada']), [1]);
        $this->actingAs($this->encargado);

        $inexistente = $this->mensajeDeError(fn () => app(RetiroService::class)->consultar('no-existe'));
        $deOtra = $this->mensajeDeError(fn () => app(RetiroService::class)->consultar($ajena->codigo_qr));

        $this->assertSame('El código QR no es válido.', $inexistente);
        $this->assertSame($inexistente, $deOtra);
    }

    public function test_no_se_puede_confirmar_el_retiro_de_otra_organizacion(): void
    {
        $ajena = $this->compraVendida(Organizacion::factory()->create(['estado' => 'aprobada']), [1]);
        $this->actingAs($this->encargado);

        try {
            app(RetiroService::class)->confirmar($ajena->codigo_qr);
            $this->fail('Se esperaba QrInvalidoException');
        } catch (QrInvalidoException) {
        }

        $this->assertFalse($ajena->fresh()->estaRetirada());
    }

    public function test_confirmar_retira_la_compra_y_todas_sus_unidades(): void
    {
        Carbon::setTestNow('2026-10-26 15:30:00');
        $compra = $this->compraVendida($this->organizacion, [1, 3, 4]);
        $this->actingAs($this->encargado);

        $resultado = app(RetiroService::class)->confirmar($compra->codigo_qr);

        $compra->refresh();
        $this->assertTrue($compra->estaRetirada());
        $this->assertSame('2026-10-26 15:30:00', $compra->retirada_en->format('Y-m-d H:i:s'));
        $this->assertSame($this->encargado->id, $compra->retirada_por);
        $this->assertTrue($compra->retiradaPor->is($this->encargado));
        $this->assertTrue($resultado->unidades->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Retirada));
        $this->assertTrue($this->unidadesDe($compra)->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Retirada
            && $u->updated_by === $this->encargado->id));
    }

    public function test_el_qr_no_se_puede_usar_dos_veces_y_el_error_indica_cuando_se_retiro(): void
    {
        Carbon::setTestNow('2026-10-26 15:30:00');
        $compra = $this->compraVendida($this->organizacion, [1]);
        $this->actingAs($this->encargado);
        app(RetiroService::class)->confirmar($compra->codigo_qr);

        foreach (['consultar', 'confirmar'] as $metodo) {
            try {
                app(RetiroService::class)->{$metodo}($compra->codigo_qr);
                $this->fail("Se esperaba QrYaUtilizadoException en {$metodo}");
            } catch (QrYaUtilizadoException $e) {
                $this->assertSame('Este QR ya fue utilizado el 26/10/2026 a las 15:30.', $e->getMessage());
                $this->assertSame('2026-10-26 15:30:00', $e->retiradaEn->format('Y-m-d H:i:s'));
            }
        }
    }

    public function test_si_alguna_unidad_no_esta_vendida_no_retira_ninguna(): void
    {
        $compra = $this->compraVendida($this->organizacion, [1, 2]);
        Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->where('numero', 2)
            ->update(['estado' => EstadoUnidad::Extraordinaria->value]);
        $this->actingAs($this->encargado);

        try {
            app(RetiroService::class)->confirmar($compra->codigo_qr);
            $this->fail('Se esperaba CompraNoRetirableException');
        } catch (CompraNoRetirableException) {
        }

        $this->assertFalse($compra->fresh()->estaRetirada());
        $this->assertSame(EstadoUnidad::Vendida, $this->unidadesDe($compra)->firstWhere('numero', 1)->estado);
    }

    public function test_una_compra_sin_unidades_no_se_puede_retirar(): void
    {
        $compra = $this->compraVendida($this->organizacion, []);
        $this->actingAs($this->encargado);

        $this->expectException(CompraNoRetirableException::class);

        app(RetiroService::class)->confirmar($compra->codigo_qr);
    }

    /**
     * @param  array<int>  $numeros
     */
    private function compraVendida(Organizacion $organizacion, array $numeros, ?string $codigo = null): Compra
    {
        $adhesion = Adhesion::factory()->vigente()->create(['organizacion_id' => $organizacion->id, 'cantidad_unidades' => 5]);

        $compra = Compra::create([
            'organizacion_id' => $organizacion->id,
            'adhesion_id' => $adhesion->id,
            'nombre' => 'Ana',
            'telefono' => '0981000000',
            'correo' => 'ana@example.com',
            'comprobante' => 'comprobantes/prueba.jpg',
            'codigo_qr' => $codigo ?? str()->random(40),
            'confirmada_en' => now(),
        ]);

        foreach ($numeros as $numero) {
            Unidad::factory()->create([
                'adhesion_id' => $adhesion->id,
                'numero' => $numero,
                'estado' => EstadoUnidad::Vendida,
            ])->forceFill(['compra_id' => $compra->id])->save();
        }

        return $compra;
    }

    private function unidadesDe(Compra $compra)
    {
        return Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->get();
    }

    private function encargadoDe(Organizacion $organizacion): User
    {
        return User::factory()->create(['rol' => Rol::EncargadoRetiro, 'organizacion_id' => $organizacion->id]);
    }

    private function mensajeDeError(callable $accion): string
    {
        try {
            $accion();
        } catch (QrInvalidoException $e) {
            return $e->getMessage();
        }

        $this->fail('Se esperaba QrInvalidoException');
    }
}
