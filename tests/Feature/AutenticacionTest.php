<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_ve_el_formulario_de_login(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Iniciar sesión');
    }

    public function test_un_usuario_autenticado_no_puede_ver_el_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect('/panel');
    }

    public function test_el_usuario_inicia_sesion_con_credenciales_correctas(): void
    {
        $usuario = User::factory()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect('/panel');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_la_sesion_se_regenera_al_iniciar_sesion(): void
    {
        $usuario = User::factory()->create();
        $this->get('/login');
        $idAnterior = session()->getId();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $this->assertNotSame($idAnterior, session()->getId());
    }

    public function test_no_inicia_sesion_con_contrasena_incorrecta(): void
    {
        $usuario = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

        $this->assertGuest();
    }

    public function test_correo_y_contrasena_son_obligatorios(): void
    {
        $this->post('/login', [])
            ->assertSessionHasErrors([
                'email' => 'El correo es obligatorio.',
                'password' => 'La contraseña es obligatoria.',
            ]);
    }

    public function test_bloquea_despues_de_cinco_intentos_fallidos(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta']);
        }

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringStartsWith('Demasiados intentos.', session('errors')->first('email'));
    }

    public function test_rechaza_el_acceso_si_la_organizacion_no_esta_aprobada(): void
    {
        $organizacion = Organizacion::factory()->create(['estado' => 'pendiente']);
        $usuario = User::factory()->create(['organizacion_id' => $organizacion->id]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors([
                'email' => 'Tu organización no está aprobada para operar. Comunicate con el administrador de la plataforma.',
            ]);

        $this->assertGuest();
    }

    public function test_permite_el_acceso_si_la_organizacion_esta_aprobada(): void
    {
        $organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $usuario = User::factory()->create(['organizacion_id' => $organizacion->id]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect('/panel');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_administrador_de_plataforma_sin_organizacion_inicia_sesion(): void
    {
        $usuario = User::factory()->create(['rol' => Rol::AdministradorPlataforma]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect('/panel');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_usuario_cierra_sesion(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_un_invitado_no_puede_cerrar_sesion(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_el_layout_muestra_nombre_rol_y_cerrar_sesion(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana Pérez', 'rol' => Rol::EncargadoRetiro]);

        $this->actingAs($usuario)
            ->get('/')
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee('Encargado de retiro')
            ->assertSee('Cerrar sesión');
    }

    public function test_el_layout_no_muestra_cerrar_sesion_a_invitados(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Cerrar sesión');
    }
}
