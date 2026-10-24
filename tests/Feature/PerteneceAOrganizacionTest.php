<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Concerns\PerteneceAOrganizacion;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerteneceAOrganizacionTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $orgA;

    private Organizacion $orgB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orgA = Organizacion::factory()->create();
        $this->orgB = Organizacion::factory()->create();

        RegistroDePrueba::withoutGlobalScopes()->insert([
            ['organizacion_id' => $this->orgA->id, 'descripcion' => 'de A'],
            ['organizacion_id' => $this->orgB->id, 'descripcion' => 'de B'],
        ]);
    }

    public function test_sin_usuario_autenticado_no_filtra(): void
    {
        $this->assertSame(2, RegistroDePrueba::count());
    }

    public function test_el_usuario_solo_ve_los_registros_de_su_organizacion(): void
    {
        $this->actingAs(User::factory()->create(['organizacion_id' => $this->orgA->id]));

        $this->assertSame(['de A'], RegistroDePrueba::pluck('descripcion')->all());
    }

    public function test_el_administrador_de_plataforma_ve_todo(): void
    {
        $this->actingAs(User::factory()->create(['rol' => Rol::AdministradorPlataforma]));

        $this->assertSame(2, RegistroDePrueba::count());
    }

    public function test_un_usuario_sin_organizacion_no_ve_nada(): void
    {
        $this->actingAs(User::factory()->create(['organizacion_id' => null]));

        $this->assertSame(0, RegistroDePrueba::count());
    }

    public function test_al_crear_asigna_la_organizacion_del_usuario(): void
    {
        $this->actingAs(User::factory()->create(['organizacion_id' => $this->orgB->id]));

        $registro = RegistroDePrueba::create(['descripcion' => 'nuevo']);

        $this->assertSame($this->orgB->id, $registro->organizacion_id);
    }

    public function test_al_crear_respeta_la_organizacion_indicada(): void
    {
        $this->actingAs(User::factory()->create(['organizacion_id' => $this->orgB->id]));

        $registro = RegistroDePrueba::create(['organizacion_id' => $this->orgA->id, 'descripcion' => 'nuevo']);

        $this->assertSame($this->orgA->id, $registro->organizacion_id);
    }
}

// Modelo auxiliar: todavía no hay modelos de negocio que usen el trait.
class RegistroDePrueba extends Model
{
    use PerteneceAOrganizacion;

    protected $table = 'registros_de_prueba';

    protected $fillable = ['organizacion_id', 'descripcion'];

    public $timestamps = false;
}
