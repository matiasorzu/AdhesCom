<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\ReservaService;
use App\Services\UnidadExtraordinariaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

/**
 * Consulta pública del avance de la recaudación (RF-09).
 */
class ConsultaPublicaTest extends TestCase
{
    use ComprasDePrueba, RefreshDatabase;

    private Organizacion $organizacion;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Club Deportivo Sur']);
    }

    public function test_responde_sin_sesion_con_los_totales_correctos(): void
    {
        $adhesion = $this->escenario();

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertOk()
            ->assertViewHas('resumen', [
                'total' => 10,
                'vendidas' => 3,
                'disponibles' => 6,
                'en_proceso' => 1,
                'extraordinarias' => 1,
                'monto_recaudado' => 15000,
                'porcentaje' => 30,
            ])
            ->assertSee('Club Deportivo Sur')
            ->assertSee('Kermés de primavera')
            ->assertSee('Gs. 15.000')
            ->assertSeeInOrder(['3', 'Vendidas', '6', 'Disponibles', '1', 'En proceso de compra']);

        $this->assertGuest();
    }

    public function test_el_monto_cuenta_vendidas_y_retiradas_sin_anuladas_ni_extraordinarias(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['precio_unitario' => 7000]);
        $this->retirar($this->comprar($adhesion, [1, 2]));
        $this->comprar($adhesion, [3]);
        $this->anular($this->comprar($adhesion, [4, 5]));
        app(UnidadExtraordinariaService::class)->registrar($adhesion);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertViewHas('resumen', fn (array $r) => $r['vendidas'] === 3 && $r['monto_recaudado'] === 21000 && $r['total'] === 10)
            ->assertSee('Gs. 21.000');
    }

    public function test_una_reserva_vencida_cuenta_como_disponible_y_una_vigente_como_en_proceso(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        app(ReservaService::class)->reservar($adhesion, [1, 2]);
        app(ReservaService::class)->reservar($adhesion, [3]);
        // Vencida sin que haya corrido el comando de liberación.
        Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)->where('numero', 3)
            ->update(['reservada_hasta' => now()->subMinute()]);

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertViewHas('resumen', fn (array $r) => $r['en_proceso'] === 2 && $r['disponibles'] === 8 && $r['vendidas'] === 0);
    }

    public function test_la_barra_muestra_el_porcentaje_y_0_sin_ventas(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['cantidad_unidades' => 8]);

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="0"', false)
            ->assertSee('width: 0%', false)
            ->assertSee('0 de 8 unidades vendidas');

        $this->comprar($adhesion, [1, 2, 3]);

        // 3 de 8 = 37,5 %: se redondea hacia abajo.
        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertSee('aria-valuenow="37"', false)
            ->assertSee('width: 37%', false)
            ->assertSee('3 de 8 unidades vendidas');

        // La página de compra muestra la misma barra y el enlace al avance.
        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertSee('aria-valuenow="37"', false)
            ->assertSee('Ver avance de la recaudación')
            ->assertSee(route('publico.avance', $adhesion->codigo_publico));
    }

    public function test_no_expone_datos_de_los_compradores(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $compra = $this->comprar($adhesion, [1, 2], ['nombre' => 'Zulma Benítez', 'telefono' => '0991555444', 'correo' => 'zulma@correo-secreto.com']);
        $this->retirar($this->comprar($adhesion, [3], ['nombre' => 'Rodrigo Insaurralde', 'telefono' => '0972333222', 'correo' => 'rodri@otro-secreto.com']));

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertOk()
            ->assertDontSee('Zulma')
            ->assertDontSee('Benítez')
            ->assertDontSee('0991555444')
            ->assertDontSee('zulma@correo-secreto.com')
            ->assertDontSee('Rodrigo')
            ->assertDontSee('0972333222')
            ->assertDontSee('rodri@otro-secreto.com')
            ->assertDontSee($compra->comprobante)
            ->assertDontSee('comprobante')
            ->assertDontSee($compra->codigo_qr);
    }

    public function test_un_codigo_inexistente_una_adhesion_eliminada_o_una_organizacion_no_aprobada_responden_404(): void
    {
        $this->get(route('publico.avance', 'noexiste12'))->assertNotFound();

        $eliminada = $this->adhesion($this->organizacion->id);
        $eliminada->delete();
        $this->get(route('publico.avance', $eliminada->codigo_publico))->assertNotFound();

        foreach (['pendiente', 'rechazada', 'suspendida'] as $estado) {
            $organizacion = Organizacion::factory()->create(['estado' => $estado]);
            $adhesion = $this->adhesion($organizacion->id);

            $this->get(route('publico.avance', $adhesion->codigo_publico))->assertNotFound();
        }
    }

    public function test_funciona_despues_de_fecha_fin(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1, 2]);

        $this->travelTo($adhesion->fecha_fin->addDay());

        $this->get(route('publico.avance', $adhesion->codigo_publico))
            ->assertOk()
            ->assertViewHas('resumen', fn (array $r) => $r['vendidas'] === 2 && $r['monto_recaudado'] === 10000);
    }

    public function test_con_un_usuario_de_otra_organizacion_da_el_mismo_resultado_que_sin_sesion(): void
    {
        $adhesion = $this->escenario();

        $sinSesion = $this->get(route('publico.avance', $adhesion->codigo_publico))->assertOk();

        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        foreach ([Rol::Tesorero, Rol::AdministradorOrganizacion] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $otra->id]);

            $conSesion = $this->actingAs($usuario)->get(route('publico.avance', $adhesion->codigo_publico))->assertOk();

            $this->assertSame($sinSesion->viewData('resumen'), $conSesion->viewData('resumen'));
            $this->assertTrue($sinSesion->viewData('adhesion')->is($conSesion->viewData('adhesion')));
            $conSesion->assertSee('Gs. 15.000')->assertSee('aria-valuenow="30"', false);
        }
    }

    public function test_el_detalle_de_la_adhesion_muestra_los_enlaces_publicos_para_copiar(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);

        foreach ([Rol::AdministradorOrganizacion, Rol::Tesorero] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);

            $this->actingAs($usuario)->get(route('adhesiones.show', $adhesion))
                ->assertOk()
                ->assertSee('value="'.route('publico.adhesion', $adhesion->codigo_publico).'"', false)
                ->assertSee('value="'.route('publico.avance', $adhesion->codigo_publico).'"', false)
                ->assertSee('data-copiar', false);
        }
    }

    public function test_la_consulta_permite_60_solicitudes_por_minuto_por_ip(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);

        for ($i = 1; $i <= 60; $i++) {
            $this->get(route('publico.avance', $adhesion->codigo_publico))->assertOk();
        }

        $this->get(route('publico.avance', $adhesion->codigo_publico))->assertTooManyRequests();
    }

    /**
     * 10 unidades a Gs. 5.000: 1-2 retiradas, 3 vendida, 4 de una compra anulada,
     * 5 con reserva vigente, 6 con reserva vencida y una extraordinaria (N.º 11).
     */
    private function escenario(): Adhesion
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['motivo' => 'Kermés de primavera']);
        $this->retirar($this->comprar($adhesion, [1, 2]));
        $this->comprar($adhesion, [3]);
        $this->anular($this->comprar($adhesion, [4]));
        app(ReservaService::class)->reservar($adhesion, [5]);
        app(ReservaService::class)->reservar($adhesion, [6]);
        Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)->where('numero', 6)
            ->update(['reservada_hasta' => now()->subMinute()]);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);

        return $adhesion;
    }
}
