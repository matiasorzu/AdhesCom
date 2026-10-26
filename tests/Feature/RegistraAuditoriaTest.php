<?php

namespace Tests\Feature;

use App\Models\Concerns\RegistraAuditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Usa DatabaseMigrations por el mismo motivo que AislamientoTest: el CREATE TABLE
 * de MySQL cierra la transacción de RefreshDatabase.
 */
class RegistraAuditoriaTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('prueba_auditoria', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('prueba_auditoria');

        parent::tearDown();
    }

    public function test_al_crear_registra_al_usuario_autenticado_como_creador_y_actualizador(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        $registro = PruebaAuditoria::create(['nombre' => 'uno'])->fresh();

        $this->assertSame($usuario->id, $registro->created_by);
        $this->assertSame($usuario->id, $registro->updated_by);
        $this->assertTrue($registro->creador->is($usuario));
        $this->assertTrue($registro->actualizador->is($usuario));
    }

    public function test_al_actualizar_solo_cambia_el_actualizador(): void
    {
        $creador = User::factory()->create();
        $editor = User::factory()->create();

        $this->actingAs($creador);
        $registro = PruebaAuditoria::create(['nombre' => 'uno']);

        $this->actingAs($editor);
        $registro->update(['nombre' => 'dos']);

        $registro = $registro->fresh();
        $this->assertSame($creador->id, $registro->created_by);
        $this->assertSame($editor->id, $registro->updated_by);
    }

    public function test_sin_usuario_autenticado_los_campos_quedan_vacios(): void
    {
        $registro = PruebaAuditoria::create(['nombre' => 'publico'])->fresh();

        $this->assertNull($registro->created_by);
        $this->assertNull($registro->updated_by);
    }
}

/**
 * Modelo auxiliar de la prueba sobre la tabla temporal prueba_auditoria.
 */
class PruebaAuditoria extends Model
{
    use RegistraAuditoria;

    protected $table = 'prueba_auditoria';

    protected $fillable = ['nombre'];
}
