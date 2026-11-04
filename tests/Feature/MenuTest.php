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

    public function test_con_sesion_la_marca_lleva_al_panel_y_sin_sesion_a_la_bienvenida(): void
    {
        $this->get('/login')->assertSee('class="navbar-brand" href="'.url('/').'"', false);

        $this->actingAs(User::factory()->create(['rol' => Rol::Tesorero]))
            ->get(route('tesoreria.index'))
            ->assertSee('class="navbar-brand" href="'.route('panel').'"', false)
            ->assertSeeInOrder(['class="nav-link active"', 'aria-current="page"', 'Tesorería', 'class="nav-link"', 'Adhesiones'], false);
    }
}
