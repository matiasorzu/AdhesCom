<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\ReservaService;
use App\Services\UnidadExtraordinariaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

/**
 * Estado de las unidades de una adhesión (RF-10).
 */
class EstadoUnidadesTest extends TestCase
{
    use ComprasDePrueba, RefreshDatabase;

    private Organizacion $organizacion;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->administrador = User::factory()->create([
            'rol' => Rol::AdministradorOrganizacion,
            'organizacion_id' => $this->organizacion->id,
        ]);
    }

    public static function filtros(): array
    {
        // 10 unidades: 1-2 vendidas, 3 retirada, 4 reserva vigente, 5 reserva vencida, 6-10 disponibles, 11 extraordinaria.
        return [
            'disponible' => ['disponible', [5, 6, 7, 8, 9, 10]],
            'reservada' => ['reservada', [4]],
            'vendida' => ['vendida', [1, 2]],
            'retirada' => ['retirada', [3]],
            'extraordinaria' => ['extraordinaria', [11]],
        ];
    }

    public function test_el_administrador_ve_todas_las_unidades_y_los_contadores_coinciden(): void
    {
        $adhesion = $this->escenario();

        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', $adhesion))
            ->assertOk()
            ->assertViewHas('unidades', fn ($unidades) => $unidades->pluck('numero')->all() === range(1, 11))
            ->assertViewHas('conteo', [
                'total' => 10,
                'disponible' => 6,
                'reservada' => 1,
                'vendida' => 2,
                'retirada' => 1,
                'extraordinaria' => 1,
            ])
            ->assertSee('aria-current="true"', false);
    }

    #[DataProvider('filtros')]
    public function test_cada_filtro_devuelve_solo_las_unidades_de_ese_estado(string $estado, array $numeros): void
    {
        $adhesion = $this->escenario();

        $respuesta = $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => $estado]))
            ->assertOk()
            ->assertViewHas('estado', $estado)
            ->assertViewHas('unidades', fn ($unidades) => $unidades->pluck('numero')->all() === $numeros);

        // El contador del filtro coincide con las filas que muestra.
        $this->assertSame(count($numeros), $respuesta->viewData('conteo')[$estado]);
    }

    public function test_las_extraordinarias_solo_aparecen_en_su_filtro_y_una_reserva_vencida_aparece_como_disponible(): void
    {
        $adhesion = $this->escenario();

        foreach (['disponible', 'reservada', 'vendida', 'retirada'] as $estado) {
            $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => $estado]))
                ->assertViewHas('unidades', fn ($unidades) => ! $unidades->contains('numero', 11));
        }

        $vigente = Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)->where('numero', 4)->sole();

        // La vencida (N.º 5) figura como disponible y sin hora de vencimiento; la vigente, con su hora.
        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => 'disponible']))
            ->assertViewHas('unidades', fn ($unidades) => $unidades->firstWhere('numero', 5)->estadoEfectivo()->value === 'disponible')
            ->assertDontSee('Reservada</span>', false);
        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => 'reservada']))
            ->assertSee('Reservada</span>', false)
            ->assertSee($vigente->reservada_hasta->format('d/m/Y H:i'));
    }

    public function test_un_estado_invalido_se_ignora_con_un_aviso(): void
    {
        $adhesion = $this->escenario();

        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => 'perdida']))
            ->assertOk()
            ->assertSee('alert-warning', false)
            ->assertSee('El estado de unidad indicado no es válido. Se muestran todas las unidades.')
            ->assertViewHas('estado', null)
            ->assertViewHas('unidades', fn ($unidades) => $unidades->count() === 11);
    }

    public function test_otra_organizacion_recibe_404_otros_roles_403_y_un_anonimo_va_al_login(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);

        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        $administradorAjeno = User::factory()->create(['rol' => Rol::AdministradorOrganizacion, 'organizacion_id' => $otra->id]);
        $this->actingAs($administradorAjeno)->get(route('adhesiones.unidades', $adhesion))->assertNotFound();

        foreach ([Rol::Tesorero, Rol::EncargadoRetiro] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
            $this->actingAs($usuario)->get(route('adhesiones.unidades', $adhesion))->assertForbidden();
        }
        $plataforma = User::factory()->create(['rol' => Rol::AdministradorPlataforma, 'organizacion_id' => null]);
        $this->actingAs($plataforma)->get(route('adhesiones.unidades', $adhesion))->assertForbidden();

        $this->post(route('logout'));
        $this->get(route('adhesiones.unidades', $adhesion))->assertRedirect('/login');
    }

    public function test_una_unidad_devuelta_por_una_anulacion_aparece_como_disponible(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $compra = $this->comprar($adhesion, [2, 3]);
        $this->anular($compra);

        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => 'disponible']))
            ->assertViewHas('unidades', fn ($unidades) => $unidades->pluck('numero')->all() === range(1, 10));
        $this->actingAs($this->administrador)->get(route('adhesiones.unidades', [$adhesion, 'estado' => 'vendida']))
            ->assertViewHas('unidades', fn ($unidades) => $unidades->isEmpty())
            ->assertSee('No hay unidades en este estado.');
    }

    public function test_el_enlace_aparece_en_el_detalle_solo_para_el_administrador(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $tesorero = User::factory()->create(['rol' => Rol::Tesorero, 'organizacion_id' => $this->organizacion->id]);

        $this->actingAs($this->administrador)->get(route('adhesiones.show', $adhesion))
            ->assertSee('Estado de unidades')
            ->assertSee(route('adhesiones.unidades', $adhesion));
        $this->actingAs($tesorero)->get(route('adhesiones.show', $adhesion))
            ->assertDontSee(route('adhesiones.unidades', $adhesion));
    }

    private function escenario(): Adhesion
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1, 2]);
        $this->retirar($this->comprar($adhesion, [3]));
        app(ReservaService::class)->reservar($adhesion, [4]);
        app(ReservaService::class)->reservar($adhesion, [5]);
        Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)->where('numero', 5)
            ->update(['reservada_hasta' => now()->subMinute()]);
        app(UnidadExtraordinariaService::class)->registrar($adhesion);

        return $adhesion;
    }
}
