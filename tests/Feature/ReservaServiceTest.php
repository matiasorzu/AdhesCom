<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Exceptions\CantidadUnidadesInvalidaException;
use App\Exceptions\UnidadNoDisponibleException;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\ReservaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReservaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reserva_las_unidades_con_un_token_comun_y_vencimiento(): void
    {
        // La columna dateTime guarda segundos, sin microsegundos.
        $this->freezeSecond();
        $adhesion = $this->adhesionConUnidades(10);

        $token = app(ReservaService::class)->reservar($adhesion, [2, 5, 7]);

        $reservadas = $this->unidades($adhesion)->where('estado', EstadoUnidad::Reservada->value)->orderBy('numero')->get();
        $this->assertSame([2, 5, 7], $reservadas->pluck('numero')->all());
        $this->assertTrue($reservadas->every(fn (Unidad $u) => $u->reserva_token === $token
            && $u->reservada_hasta->equalTo(now()->addMinutes(10))));
        $this->assertSame(7, $this->unidades($adhesion)->where('estado', EstadoUnidad::Disponible->value)->count());
    }

    public static function cantidadesLimite(): array
    {
        return [
            'una' => [[4]],
            'cinco' => [[1, 2, 3, 4, 5]],
        ];
    }

    #[DataProvider('cantidadesLimite')]
    public function test_reserva_entre_1_y_5_unidades(array $numeros): void
    {
        $adhesion = $this->adhesionConUnidades(10);

        $token = app(ReservaService::class)->reservar($adhesion, $numeros);

        $this->assertSame(count($numeros), $this->unidades($adhesion)->where('reserva_token', $token)
            ->where('estado', EstadoUnidad::Reservada->value)->count());
    }

    public static function cantidadesInvalidas(): array
    {
        return [
            'ninguna' => [[]],
            'seis' => [[1, 2, 3, 4, 5, 6]],
        ];
    }

    #[DataProvider('cantidadesInvalidas')]
    public function test_rechaza_cantidades_fuera_del_rango(array $numeros): void
    {
        $adhesion = $this->adhesionConUnidades(10);

        $this->expectException(CantidadUnidadesInvalidaException::class);

        app(ReservaService::class)->reservar($adhesion, $numeros);
    }

    public function test_si_una_unidad_no_esta_disponible_no_reserva_ninguna(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        $this->unidades($adhesion)->where('numero', 3)->update(['estado' => EstadoUnidad::Vendida->value]);

        try {
            app(ReservaService::class)->reservar($adhesion, [1, 3]);
            $this->fail('Se esperaba UnidadNoDisponibleException');
        } catch (UnidadNoDisponibleException $e) {
            $this->assertSame([3], $e->numeros);
        }

        $this->assertSame(EstadoUnidad::Disponible, $this->unidades($adhesion)->where('numero', 1)->first()->estado);
    }

    public function test_si_una_unidad_de_la_lista_tiene_reserva_vigente_no_reserva_ninguna(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        $primero = app(ReservaService::class)->reservar($adhesion, [2]);

        try {
            app(ReservaService::class)->reservar($adhesion, [1, 2, 3]);
            $this->fail('Se esperaba UnidadNoDisponibleException');
        } catch (UnidadNoDisponibleException $e) {
            $this->assertSame([2], $e->numeros);
        }

        $this->assertSame(EstadoUnidad::Disponible, $this->unidades($adhesion)->where('numero', 1)->first()->estado);
        $this->assertSame(EstadoUnidad::Disponible, $this->unidades($adhesion)->where('numero', 3)->first()->estado);
        $this->assertSame($primero, $this->unidades($adhesion)->where('numero', 2)->first()->reserva_token);
    }

    public function test_un_numero_inexistente_en_la_adhesion_no_es_reservable(): void
    {
        $adhesion = $this->adhesionConUnidades(5);

        $this->expectException(UnidadNoDisponibleException::class);

        app(ReservaService::class)->reservar($adhesion, [6]);
    }

    public function test_una_reserva_vigente_no_puede_tomarse(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        app(ReservaService::class)->reservar($adhesion, [1]);

        $this->travel(9)->minutes();

        $this->expectException(UnidadNoDisponibleException::class);
        app(ReservaService::class)->reservar($adhesion, [1]);
    }

    public function test_una_reserva_vencida_puede_tomarse_con_un_token_nuevo(): void
    {
        $adhesion = $this->adhesionConUnidades(5);
        $primero = app(ReservaService::class)->reservar($adhesion, [1]);

        $this->travel(11)->minutes();
        $segundo = app(ReservaService::class)->reservar($adhesion, [1]);

        $this->assertNotSame($primero, $segundo);
        $this->assertSame($segundo, $this->unidades($adhesion)->where('numero', 1)->first()->reserva_token);
    }

    public function test_solo_reserva_unidades_de_la_adhesion_indicada(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $otra = $this->adhesionConUnidades(3);

        app(ReservaService::class)->reservar($adhesion, [1]);

        $this->assertSame(EstadoUnidad::Disponible, $this->unidades($otra)->where('numero', 1)->first()->estado);
    }

    public function test_no_depende_del_usuario_con_sesion_iniciada(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->actingAs(User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]));

        app(ReservaService::class)->reservar($adhesion, [1]);

        $this->assertSame(EstadoUnidad::Reservada, $this->unidades($adhesion)->where('numero', 1)->first()->estado);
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
