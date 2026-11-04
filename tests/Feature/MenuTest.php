<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    private const RUTAS_DEL_MENU = [
        'adhesiones.index', 'usuarios.index', 'reportes.adherentes', 'bitacora.index',
        'tesoreria.index', 'retiro.formulario', 'plataforma.solicitudes', 'plataforma.bitacora',
    ];

    public static function menus(): array
    {
        return [
            'administrador de organización' => [Rol::AdministradorOrganizacion, ['adhesiones.index', 'usuarios.index', 'reportes.adherentes', 'bitacora.index']],
            'tesorero' => [Rol::Tesorero, ['tesoreria.index', 'adhesiones.index']],
            'encargado de retiro' => [Rol::EncargadoRetiro, ['retiro.formulario']],
            'administrador de plataforma' => [Rol::AdministradorPlataforma, ['plataforma.solicitudes', 'plataforma.bitacora']],
        ];
    }

    #[DataProvider('menus')]
    public function test_cada_rol_ve_solo_los_enlaces_de_su_menu(Rol $rol, array $propias): void
    {
        // Página sin enlaces propios: lo que se ve es solo el menú.
        $respuesta = $this->actingAs(User::factory()->create(['rol' => $rol]))->get(route('password.cambiar'))->assertOk();

        foreach (self::RUTAS_DEL_MENU as $ruta) {
            $enlace = 'href="'.route($ruta).'"';
            in_array($ruta, $propias, true) ? $respuesta->assertSee($enlace, false) : $respuesta->assertDontSee($enlace, false);
        }
    }

    public function test_la_marca_adhescom_lleva_siempre_a_las_adhesiones_disponibles(): void
    {
        $marca = 'href="'.route('inicio').'">AdhesCom</a>';

        $this->get('/login')->assertSee($marca, false);

        $this->actingAs(User::factory()->create(['rol' => Rol::Tesorero]))
            ->get(route('tesoreria.index'))
            ->assertSee($marca, false)
            ->assertSeeInOrder(['Mi panel', 'class="nav-link active"', 'aria-current="page"', 'Tesorería', 'class="nav-link"', 'Adhesiones'], false);
    }

    private const BOTON_VOLVER = '" class="btn btn-outline-secondary btn-sm mb-3" id="boton-volver"';

    public function test_el_boton_volver_retrocede_en_el_historial_con_respaldo_al_inicio_o_al_panel(): void
    {
        // El respaldo no depende de la página anterior: un enlace a ella alternaría entre dos páginas.
        $this->from(route('solicitudes.formulario'))->get('/login')
            ->assertSee('href="'.route('inicio').self::BOTON_VOLVER, false)
            ->assertSee('history.back()', false);

        $this->actingAs(User::factory()->create(['rol' => Rol::Tesorero]))
            ->get(route('tesoreria.index'))
            ->assertSee('href="'.route('panel').self::BOTON_VOLVER, false);

        $this->get(route('inicio'))->assertDontSee('id="boton-volver"', false);
    }

    public function test_sin_sesion_muestra_las_secciones_publicas_y_el_ingreso(): void
    {
        $this->get('/login')
            ->assertSee('href="'.route('inicio').'"', false)
            ->assertSee('href="'.route('solicitudes.formulario').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('href="'.route('panel').'"', false)
            ->assertDontSee('Cerrar sesión');
    }

    public function test_con_sesion_muestra_el_panel_el_cambio_de_contrasena_y_la_salida(): void
    {
        $this->actingAs(User::factory()->create(['rol' => Rol::EncargadoRetiro]))
            ->get(route('retiro.formulario'))
            ->assertSee('href="'.route('panel').'"', false)
            ->assertSee('href="'.route('password.cambiar').'"', false)
            ->assertSee('Cerrar sesión')
            ->assertDontSee('href="'.route('login').'"', false);
    }
}
