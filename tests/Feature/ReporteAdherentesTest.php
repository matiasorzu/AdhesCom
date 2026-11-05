<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

/**
 * Reporte por adherente (RF-11).
 */
class ReporteAdherentesTest extends TestCase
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

    public function test_dos_compras_de_la_misma_persona_son_una_sola_fila(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1, 2]);
        $this->comprar($adhesion, [3]);

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertOk()
            ->assertViewHas('aportes', fn ($aportes) => $aportes->all() === [[
                'nombre' => 'ana pérez',
                'telefono' => '0981000000',
                'correo' => 'ana@example.com',
                'compras' => 2,
                'unidades' => 3,
                'monto' => 15000,
            ]])
            ->assertSee('Ana Pérez')
            ->assertSee('Gs. 15.000')
            ->assertSee('es informativo')
            ->assertSee('nombre, teléfono y correo coinciden');
    }

    public function test_mayusculas_espacios_y_formato_del_telefono_se_agrupan_pero_otro_telefono_no(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1], ['nombre' => 'Ana Pérez', 'telefono' => '0981 000-000', 'correo' => 'ANA@Example.com']);
        $this->comprar($adhesion, [2], ['nombre' => '  ana   PÉREZ ', 'telefono' => '(0981) 000000', 'correo' => ' ana@example.com ']);
        $this->comprar($adhesion, [3], ['nombre' => 'Ana Pérez', 'telefono' => '0982111111', 'correo' => 'ana@example.com']);

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertViewHas('aportes', fn ($aportes) => $aportes->map(fn ($f) => [$f['telefono'], $f['compras'], $f['unidades']])->all() === [
                ['0981000000', 2, 2],
                ['0982111111', 1, 1],
            ]);
    }

    public function test_el_monto_usa_el_precio_de_cada_adhesion(): void
    {
        $barata = $this->adhesion($this->organizacion->id, ['precio_unitario' => 5000]);
        $cara = $this->adhesion($this->organizacion->id, ['precio_unitario' => 1000000]);
        $this->comprar($barata, [1, 2]);
        $this->comprar($cara, [1]);

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertViewHas('aportes', fn ($aportes) => $aportes->sole()['monto'] === 1010000 && $aportes->sole()['unidades'] === 3)
            ->assertSee('Gs. 1.010.000');
    }

    public function test_las_anuladas_no_cuentan_y_las_retiradas_si(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->retirar($this->comprar($adhesion, [1, 2]));
        $this->anular($this->comprar($adhesion, [3, 4, 5]));
        $this->anular($this->comprar($adhesion, [6], ['nombre' => 'Solo Anulada', 'telefono' => '0971', 'correo' => 'anulada@example.com']));

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertViewHas('aportes', fn ($aportes) => $aportes->all() === [[
                'nombre' => 'ana pérez',
                'telefono' => '0981000000',
                'correo' => 'ana@example.com',
                'compras' => 1,
                'unidades' => 2,
                'monto' => 10000,
            ]])
            ->assertDontSee('Solo Anulada');
    }

    public function test_solo_aparecen_compras_de_la_organizacion_y_el_filtro_por_adhesion_funciona(): void
    {
        $primera = $this->adhesion($this->organizacion->id, ['motivo' => 'Kermés']);
        $segunda = $this->adhesion($this->organizacion->id, ['motivo' => 'Polladas']);
        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        $ajena = $this->adhesion($otra->id, ['motivo' => 'Adhesión ajena']);
        $this->comprar($primera, [1, 2]);
        $this->comprar($segunda, [1], ['nombre' => 'Beto Gómez', 'telefono' => '0972', 'correo' => 'beto@example.com']);
        $this->comprar($ajena, [1], ['nombre' => 'Persona Ajena', 'telefono' => '0973', 'correo' => 'ajena@example.com']);

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertViewHas('aportes', fn ($aportes) => $aportes->pluck('nombre')->all() === ['ana pérez', 'beto gómez'])
            ->assertSeeInOrder(['Total general', '2', '3', 'Gs. 15.000'])
            ->assertSee('Kermés')
            ->assertSee('Polladas')
            ->assertDontSee('Persona Ajena')
            ->assertDontSee('Adhesión ajena');

        $this->actingAs($this->administrador)->get(route('reportes.adherentes', ['adhesion' => $segunda->id]))
            ->assertViewHas('adhesionId', $segunda->id)
            ->assertViewHas('aportes', fn ($aportes) => $aportes->pluck('nombre')->all() === ['beto gómez']);

        // Una adhesión de otra organización no filtra ni muestra sus compras.
        $this->actingAs($this->administrador)->get(route('reportes.adherentes', ['adhesion' => $ajena->id]))
            ->assertSee('alert-warning', false)
            ->assertViewHas('adhesionId', null)
            ->assertViewHas('aportes', fn ($aportes) => $aportes->count() === 2)
            ->assertDontSee('Persona Ajena');
    }

    public function test_dos_compras_de_5_unidades_de_la_misma_persona_no_tienen_restriccion(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1, 2, 3, 4, 5]);
        $this->comprar($adhesion, [6, 7, 8, 9, 10]);

        $this->assertSame(10, Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)
            ->where('estado', EstadoUnidad::Vendida->value)->count());

        $this->actingAs($this->administrador)->get(route('reportes.adherentes'))
            ->assertViewHas('aportes', fn ($aportes) => $aportes->sole()['compras'] === 2 && $aportes->sole()['unidades'] === 10);
    }

    public function test_otros_roles_reciben_403_y_un_anonimo_va_al_login(): void
    {
        foreach ([Rol::Tesorero, Rol::EncargadoRetiro] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
            $this->actingAs($usuario)->get(route('reportes.adherentes'))->assertForbidden();
            $this->actingAs($usuario)->get('/panel')->assertDontSee('class="nav-link" href="'.route('reportes.adherentes').'"', false);
        }
        $plataforma = User::factory()->create(['rol' => Rol::AdministradorPlataforma, 'organizacion_id' => null]);
        $this->actingAs($plataforma)->get(route('reportes.adherentes'))->assertForbidden();

        $this->actingAs($this->administrador)->get('/panel')->assertSee(route('reportes.adherentes'));

        $this->post(route('logout'));
        $this->get(route('reportes.adherentes'))->assertRedirect('/login');
    }
}
