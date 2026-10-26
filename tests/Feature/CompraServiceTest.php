<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Exceptions\ReservaVencidaException;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\CompraService;
use App\Services\ReservaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CompraServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_confirma_la_compra_y_vende_las_unidades(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        $token = app(ReservaService::class)->reservar($adhesion, [1, 4]);

        $compra = $this->confirmar($adhesion, $token);

        $this->assertSame($adhesion->organizacion_id, $compra->organizacion_id);
        $this->assertSame(40, strlen($compra->codigo_qr));
        $this->assertNotNull($compra->confirmada_en);
        $this->assertSame('Ana', $compra->nombre);
        $this->assertStringStartsWith("comprobantes/{$adhesion->id}/", $compra->comprobante);
        Storage::disk('local')->assertExists($compra->comprobante);

        $vendidas = $this->unidades($adhesion)->where('compra_id', $compra->id)->orderBy('numero')->get();
        $this->assertSame([1, 4], $vendidas->pluck('numero')->all());
        $this->assertTrue($vendidas->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Vendida
            && $u->reserva_token === null
            && $u->reservada_hasta === null));
    }

    public function test_cada_compra_tiene_un_codigo_qr_distinto(): void
    {
        $adhesion = $this->adhesionConUnidades(5);

        $primera = $this->confirmar($adhesion, app(ReservaService::class)->reservar($adhesion, [1]));
        $segunda = $this->confirmar($adhesion, app(ReservaService::class)->reservar($adhesion, [2]));

        $this->assertNotSame($primera->codigo_qr, $segunda->codigo_qr);
    }

    public function test_con_la_reserva_vencida_libera_las_unidades_y_no_crea_la_compra(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        $token = app(ReservaService::class)->reservar($adhesion, [1, 2]);

        $this->travel(11)->minutes();

        $this->assertReservaVencida($adhesion, $token);

        $unidades = $this->unidades($adhesion)->whereIn('numero', [1, 2])->get();
        $this->assertTrue($unidades->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Disponible
            && $u->reserva_token === null
            && $u->reservada_hasta === null));
    }

    public function test_con_un_token_inexistente_no_crea_la_compra(): void
    {
        $adhesion = $this->adhesionConUnidades(5);

        $this->assertReservaVencida($adhesion, 'token-inexistente');
    }

    public function test_el_token_de_otra_adhesion_no_sirve(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $otra = $this->adhesionConUnidades(3);
        $token = app(ReservaService::class)->reservar($otra, [1]);

        $this->assertReservaVencida($adhesion, $token);
        $this->assertSame(EstadoUnidad::Reservada, $this->unidades($otra)->where('numero', 1)->first()->estado);
    }

    public function test_si_falla_despues_de_guardar_el_archivo_no_queda_nada(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $token = app(ReservaService::class)->reservar($adhesion, [1]);

        DB::listen(function (QueryExecuted $consulta) {
            if (str_starts_with($consulta->sql, 'update `unidades`')) {
                throw new RuntimeException('Falla simulada');
            }
        });

        try {
            $this->confirmar($adhesion, $token);
            $this->fail('Se esperaba la excepción');
        } catch (RuntimeException $e) {
            $this->assertSame('Falla simulada', $e->getMessage());
        }

        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(EstadoUnidad::Reservada, $this->unidades($adhesion)->where('numero', 1)->first()->estado);
    }

    public function test_la_compra_toma_la_organizacion_de_la_adhesion_y_no_la_del_usuario(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->actingAs(User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]));

        $compra = $this->confirmar($adhesion, app(ReservaService::class)->reservar($adhesion, [1]));

        $this->assertSame($adhesion->organizacion_id, $compra->organizacion_id);
    }

    private function confirmar(Adhesion $adhesion, string $token): Compra
    {
        return app(CompraService::class)->confirmar(
            $adhesion,
            $token,
            ['nombre' => 'Ana', 'telefono' => '0981000000', 'correo' => 'ana@example.com'],
            // create() en vez de image(): image() necesita la extensión GD.
            UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        );
    }

    private function assertReservaVencida(Adhesion $adhesion, string $token): void
    {
        try {
            $this->confirmar($adhesion, $token);
            $this->fail('Se esperaba ReservaVencidaException');
        } catch (ReservaVencidaException) {
        }

        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function adhesionConUnidades(int $cantidad): Adhesion
    {
        $adhesion = Adhesion::factory()->vigente()->create(['cantidad_unidades' => $cantidad]);
        foreach (range(1, $cantidad) as $numero) {
            Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => $numero]);
        }

        return $adhesion;
    }

    private function unidades(Adhesion $adhesion): Builder
    {
        return Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id);
    }
}
