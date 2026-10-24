<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Fase0Test extends TestCase
{
    use RefreshDatabase;

    public function test_se_guardan_dos_organizaciones_creadas_con_la_factory(): void
    {
        $organizaciones = Organizacion::factory()->count(2)->create();

        $this->assertDatabaseCount('organizaciones', 2);
        foreach ($organizaciones as $organizacion) {
            $this->assertDatabaseHas('organizaciones', [
                'id' => $organizacion->id,
                'nombre' => $organizacion->nombre,
            ]);
        }
    }

    public function test_el_cast_de_rol_devuelve_una_instancia_del_enum(): void
    {
        $organizacion = Organizacion::factory()->create();

        $usuario = User::factory()->create([
            'organizacion_id' => $organizacion->id,
            'rol' => Rol::Tesorero,
        ])->fresh();

        $this->assertInstanceOf(Rol::class, $usuario->rol);
        $this->assertSame(Rol::Tesorero, $usuario->rol);
        $this->assertSame($organizacion->id, $usuario->organizacion_id);
    }
}
