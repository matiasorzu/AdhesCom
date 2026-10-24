<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_una_organizacion_nueva_queda_pendiente(): void
    {
        $organizacion = Organizacion::create(['nombre' => 'Comisión vecinal']);

        $this->assertSame('pendiente', $organizacion->fresh()->estado);
    }

    public function test_un_usuario_pertenece_a_una_organizacion(): void
    {
        $organizacion = Organizacion::factory()->create();
        $usuario = User::factory()->create(['organizacion_id' => $organizacion->id]);

        $this->assertTrue($usuario->organizacion->is($organizacion));
        $this->assertTrue($organizacion->users->first()->is($usuario));
    }

    public function test_el_rol_se_convierte_al_enum_y_por_defecto_es_tesorero(): void
    {
        $usuario = User::factory()->create()->fresh();

        $this->assertSame(Rol::Tesorero, $usuario->rol);
    }

    public function test_al_borrar_la_organizacion_el_usuario_queda_sin_organizacion(): void
    {
        $organizacion = Organizacion::factory()->create();
        $usuario = User::factory()->create(['organizacion_id' => $organizacion->id]);

        $organizacion->forceDelete();

        $this->assertNull($usuario->fresh()->organizacion_id);
    }
}
