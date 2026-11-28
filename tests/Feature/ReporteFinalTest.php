<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\ReservaService;
use App\Services\UnidadExtraordinariaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

/**
 * Reporte final de adhesión (RF-12).
 */
class ReporteFinalTest extends TestCase
{
    use ComprasDePrueba, RefreshDatabase;

    private Organizacion $organizacion;

    private User $administrador;

    private User $tesorero;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->administrador = $this->usuario(Rol::AdministradorOrganizacion);
        $this->tesorero = $this->usuario(Rol::Tesorero);
    }

    public function test_muestra_las_cifras_de_una_adhesion_finalizada(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, [
            'motivo' => 'Kermés',
            'categoria' => 'por_definir',
            'precio_unitario' => 5000,
            'cantidad_unidades' => 10,
        ]);
        $this->comprar($adhesion, [1, 2]);
        $this->retirar($this->comprar($adhesion, [3]));
        $this->anular($this->comprar($adhesion, [4, 5]));
        $this->actingAs($this->tesorero);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);
        $this->travelTo($adhesion->fresh()->fecha_fin->addMinute());

        $this->actingAs($this->administrador)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertOk()
            ->assertViewHas('reporte', [
                'disponibles' => 7,
                'vendidas' => 2,
                'retiradas' => 1,
                'extraordinarias' => 1,
                'monto_recaudado' => 15000,
            ])
            ->assertSee('Kermés')
            ->assertSee('por_definir')
            ->assertSee('Gs. 5.000')
            ->assertSee('Gs. 15.000')
            ->assertSee('Unidades extraordinarias');
    }

    public function test_una_reserva_todavia_vigente_despues_de_la_fecha_de_fin_cuenta_como_disponible(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['cantidad_unidades' => 10])->fresh();
        $this->travelTo($adhesion->fecha_fin->subMinutes(2));
        app(ReservaService::class)->reservar($adhesion, [1, 2]);
        // La reserva dura 10 minutos: sigue vigente un minuto después de la fecha de fin.
        $this->travelTo($adhesion->fecha_fin->addMinute());

        $this->actingAs($this->tesorero)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertOk()
            ->assertViewHas('reporte', fn (array $reporte) => $reporte['disponibles'] === 10);
    }

    public function test_hasta_la_fecha_de_fin_inclusive_muestra_un_aviso_sin_cifras(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id)->fresh();
        $this->comprar($adhesion, [1]);
        $this->travelTo($adhesion->fecha_fin);

        $this->actingAs($this->tesorero)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertOk()
            ->assertViewHas('reporte', null)
            ->assertSee('todavía no finalizó')
            ->assertSee($adhesion->fecha_fin->format('d/m/Y H:i'))
            ->assertDontSee('Total recaudado');

        $this->travel(1)->second();

        $this->get(route('adhesiones.reporte-final', $adhesion))
            ->assertViewHas('reporte', fn ($reporte) => $reporte['vendidas'] === 1)
            ->assertSee('Total recaudado');
    }

    public function test_no_muestra_datos_personales_de_los_compradores(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1], ['nombre' => 'Carla Benítez', 'telefono' => '0985123456', 'correo' => 'carla@example.com']);
        $this->travelTo($adhesion->fresh()->fecha_fin->addDay());

        $this->actingAs($this->administrador)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertOk()
            ->assertDontSee('Carla')
            ->assertDontSee('0985123456')
            ->assertDontSee('carla@example.com');
    }

    public function test_otros_roles_reciben_403_un_anonimo_va_al_login_y_otra_organizacion_da_404(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $ajena = $this->adhesion(Organizacion::factory()->create(['estado' => 'aprobada'])->id);
        $this->travelTo($adhesion->fresh()->fecha_fin->addDay());

        $this->get(route('adhesiones.reporte-final', $adhesion))->assertRedirect(route('login'));

        $this->actingAs($this->usuario(Rol::EncargadoRetiro))
            ->get(route('adhesiones.reporte-final', $adhesion))->assertForbidden();
        $this->actingAs(User::factory()->create(['rol' => Rol::AdministradorPlataforma, 'organizacion_id' => null]))
            ->get(route('adhesiones.reporte-final', $adhesion))->assertForbidden();

        $this->actingAs($this->administrador)->get(route('adhesiones.reporte-final', $ajena))->assertNotFound();
        $this->actingAs($this->tesorero)->get(route('adhesiones.reporte-final', $ajena))->assertNotFound();
    }

    public function test_el_enlace_aparece_solo_cuando_la_adhesion_finalizo(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $enlace = route('adhesiones.reporte-final', $adhesion);

        foreach ([$this->administrador, $this->tesorero] as $usuario) {
            $this->actingAs($usuario)->get(route('adhesiones.show', $adhesion))->assertDontSee($enlace);
        }
        $this->actingAs($this->tesorero)->get(route('tesoreria.adhesion', $adhesion))->assertDontSee($enlace);

        $this->travelTo($adhesion->fresh()->fecha_fin->addDay());

        foreach ([$this->administrador, $this->tesorero] as $usuario) {
            $this->actingAs($usuario)->get(route('adhesiones.show', $adhesion))->assertSee($enlace)->assertSee('Reporte final');
        }
        $this->actingAs($this->tesorero)->get(route('tesoreria.adhesion', $adhesion))->assertSee($enlace);
    }

    public function test_esta_finalizada_es_el_complemento_de_vigente_despues_del_fin(): void
    {
        $adhesion = Adhesion::factory()->make(['fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->startOfSecond()]);

        $this->travelTo($adhesion->fecha_fin);
        $this->assertTrue($adhesion->estaVigente());
        $this->assertFalse($adhesion->estaFinalizada());

        $this->travel(1)->second();
        $this->assertFalse($adhesion->estaVigente());
        $this->assertTrue($adhesion->estaFinalizada());
    }

    public function test_no_finalizada_no_muestra_ninguna_cifra_del_reporte(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['precio_unitario' => 5000]);
        $this->comprar($adhesion, [1, 2]);

        $this->actingAs($this->administrador)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertOk()
            ->assertSee('todavía no finalizó')
            ->assertDontSee('Gs. 10.000')
            ->assertDontSee('Disponibles')
            ->assertDontSee('Vendidas')
            ->assertDontSee('Retiradas')
            ->assertDontSee('Unidades extraordinarias');
    }

    public function test_las_compras_anuladas_no_suman_al_total(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['precio_unitario' => 5000, 'cantidad_unidades' => 10]);
        $this->anular($this->comprar($adhesion, [1, 2, 3]));
        $this->comprar($adhesion, [4]);
        $this->travelTo($adhesion->fresh()->fecha_fin->addMinute());

        $this->actingAs($this->tesorero)->get(route('adhesiones.reporte-final', $adhesion))
            ->assertViewHas('reporte', fn (array $r) => $r['monto_recaudado'] === 5000 && $r['vendidas'] === 1 && $r['disponibles'] === 9)
            ->assertSee('Gs. 5.000')
            ->assertDontSee('Gs. 20.000');
    }

    public function test_las_unidades_extraordinarias_aparecen_aparte_y_no_suman_al_total(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id, ['precio_unitario' => 5000, 'cantidad_unidades' => 10]);
        $this->comprar($adhesion, [1]);
        $this->actingAs($this->tesorero);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);
        $this->travelTo($adhesion->fresh()->fecha_fin->addMinute());

        $this->get(route('adhesiones.reporte-final', $adhesion))
            ->assertViewHas('reporte', fn (array $r) => $r['extraordinarias'] === 2 && $r['monto_recaudado'] === 5000 && $r['disponibles'] === 9)
            ->assertSeeInOrder(['Total recaudado', 'Gs. 5.000', 'Unidades extraordinarias', '2'])
            ->assertDontSee('Gs. 15.000');
    }

    public function test_administrador_y_tesorero_acceden(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->travelTo($adhesion->fresh()->fecha_fin->addDay());

        foreach ([$this->administrador, $this->tesorero] as $usuario) {
            $this->actingAs($usuario)->get(route('adhesiones.reporte-final', $adhesion))
                ->assertOk()
                ->assertSee('Total recaudado');
        }
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
    }
}
