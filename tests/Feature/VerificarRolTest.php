<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VerificarRolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'rol:administrador_organizacion,tesorero'])
            ->get('/prueba-rol', fn () => 'contenido protegido');
    }

    public function test_permite_el_acceso_a_un_rol_permitido(): void
    {
        $usuario = User::factory()->create(['rol' => Rol::Tesorero]);

        $this->actingAs($usuario)
            ->get('/prueba-rol')
            ->assertOk()
            ->assertSee('contenido protegido');
    }

    public function test_responde_403_a_un_rol_no_permitido(): void
    {
        $usuario = User::factory()->create(['rol' => Rol::EncargadoRetiro]);

        $this->actingAs($usuario)
            ->get('/prueba-rol')
            ->assertForbidden()
            ->assertSee('No tenés permiso para acceder a esta página.');
    }

    public function test_redirige_al_login_a_un_usuario_anonimo(): void
    {
        $this->get('/prueba-rol')->assertRedirect('/login');
    }
}
