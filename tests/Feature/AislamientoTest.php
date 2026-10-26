<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Concerns\PerteneceAOrganizacion;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Aislamiento entre organizaciones (RN-05, RNF-02).
 *
 * Usa DatabaseMigrations y no RefreshDatabase porque el CREATE TABLE de MySQL
 * cierra implícitamente la transacción que RefreshDatabase abre en cada prueba.
 */
class AislamientoTest extends TestCase
{
    use DatabaseMigrations;

    private Organizacion $organizacionA;

    private Organizacion $organizacionB;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('prueba_aislamiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->constrained('organizaciones');
            $table->string('nombre');
            $table->timestamps();
        });

        $this->organizacionA = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->organizacionB = Organizacion::factory()->create(['estado' => 'aprobada']);

        // Sin usuario autenticado el scope no filtra ni asigna organización.
        PruebaAislamiento::create(['organizacion_id' => $this->organizacionA->id, 'nombre' => 'A uno']);
        PruebaAislamiento::create(['organizacion_id' => $this->organizacionA->id, 'nombre' => 'A dos']);
        PruebaAislamiento::create(['organizacion_id' => $this->organizacionB->id, 'nombre' => 'B uno']);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('prueba_aislamiento');

        parent::tearDown();
    }

    public function test_un_tesorero_de_a_solo_ve_los_registros_de_a(): void
    {
        $this->actingAs($this->tesorero($this->organizacionA));

        $this->assertEqualsCanonicalizing(['A uno', 'A dos'], PruebaAislamiento::pluck('nombre')->all());
    }

    public function test_un_tesorero_de_b_no_ve_registros_de_a(): void
    {
        $this->actingAs($this->tesorero($this->organizacionB));

        $this->assertSame(0, PruebaAislamiento::where('organizacion_id', $this->organizacionA->id)->count());
        $this->assertSame(['B uno'], PruebaAislamiento::pluck('nombre')->all());
    }

    public function test_el_administrador_de_plataforma_ve_los_registros_de_ambas(): void
    {
        $this->actingAs(User::factory()->create(['rol' => Rol::AdministradorPlataforma]));

        $this->assertSame(3, PruebaAislamiento::count());
    }

    public function test_un_usuario_sin_organizacion_que_no_es_administrador_de_plataforma_no_ve_nada(): void
    {
        $this->actingAs(User::factory()->create(['rol' => Rol::Tesorero, 'organizacion_id' => null]));

        $this->assertSame(0, PruebaAislamiento::count());
    }

    public function test_al_crear_se_asigna_la_organizacion_del_usuario_autenticado(): void
    {
        $this->actingAs($this->tesorero($this->organizacionB));

        $registro = PruebaAislamiento::create(['nombre' => 'B dos']);

        $this->assertSame($this->organizacionB->id, $registro->fresh()->organizacion_id);
    }

    private function tesorero(Organizacion $organizacion): User
    {
        return User::factory()->create(['rol' => Rol::Tesorero, 'organizacion_id' => $organizacion->id]);
    }
}

/**
 * Modelo auxiliar de la prueba sobre la tabla temporal prueba_aislamiento.
 */
class PruebaAislamiento extends Model
{
    use PerteneceAOrganizacion;

    protected $table = 'prueba_aislamiento';

    protected $fillable = ['organizacion_id', 'nombre'];
}
