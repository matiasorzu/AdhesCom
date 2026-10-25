<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public static function paneles(): array
    {
        return [
            'administrador de plataforma' => [Rol::AdministradorPlataforma, 'Panel del administrador de plataforma'],
            'administrador de organización' => [Rol::AdministradorOrganizacion, 'Panel del administrador de organización'],
            'tesorero' => [Rol::Tesorero, 'Panel del tesorero'],
            'encargado de retiro' => [Rol::EncargadoRetiro, 'Panel del encargado de retiro'],
        ];
    }

    #[DataProvider('paneles')]
    public function test_cada_rol_ve_su_panel(Rol $rol, string $titulo): void
    {
        $usuario = User::factory()->create(['rol' => $rol]);

        $this->actingAs($usuario)
            ->get('/panel')
            ->assertOk()
            ->assertViewIs('panel.'.$rol->value)
            ->assertSee($titulo);
    }

    public function test_un_invitado_es_redirigido_al_login_desde_el_panel(): void
    {
        $this->get('/panel')->assertRedirect('/login');
    }

    public static function rutasDeAndamiaje(): array
    {
        return [
            'plataforma' => ['/plataforma', [Rol::AdministradorPlataforma]],
            'organización' => ['/organizacion', [Rol::AdministradorOrganizacion, Rol::Tesorero]],
            'retiro' => ['/retiro', [Rol::EncargadoRetiro]],
        ];
    }

    #[DataProvider('rutasDeAndamiaje')]
    public function test_las_rutas_de_andamiaje_respetan_el_rol(string $ruta, array $permitidos): void
    {
        foreach (Rol::cases() as $rol) {
            $usuario = User::factory()->create(['rol' => $rol]);
            $esperado = in_array($rol, $permitidos, true) ? 200 : 403;

            $this->actingAs($usuario)->get($ruta)->assertStatus($esperado);
        }
    }
}
