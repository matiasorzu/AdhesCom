<?php

namespace Tests\Feature;

use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\Unidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Los errores de validación se muestran también debajo de cada campo, no solo arriba.
 */
class ErroresEnCampoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_formulario_de_compra_muestra_el_error_en_el_campo_y_pide_volver_a_adjuntar(): void
    {
        Storage::fake('local');
        $adhesion = Adhesion::factory()->vigente()->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'cantidad_unidades' => 1,
        ]);
        Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => 1]);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $this->from(route('publico.comprar', $adhesion->codigo_publico))
            ->followingRedirects()
            ->post(route('publico.confirmar', $adhesion->codigo_publico), ['telefono' => '0981000000', 'correo' => 'ana@example.com'])
            ->assertSee('<div class="invalid-feedback">El nombre es obligatorio.</div>', false)
            ->assertSee('<div class="invalid-feedback">Adjuntá el comprobante de la transferencia.</div>', false)
            ->assertSee('Volvé a adjuntar el comprobante');
    }

    public function test_sin_errores_el_formulario_de_compra_no_pide_volver_a_adjuntar(): void
    {
        $adhesion = Adhesion::factory()->vigente()->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'cantidad_unidades' => 1,
        ]);
        Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => 1]);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $this->get(route('publico.comprar', $adhesion->codigo_publico))
            ->assertOk()
            ->assertDontSee('invalid-feedback', false)
            ->assertDontSee('Volvé a adjuntar el comprobante');
    }

    public function test_el_login_muestra_el_error_en_el_campo(): void
    {
        $this->from('/login')
            ->followingRedirects()
            ->post('/login', ['email' => '', 'password' => ''])
            ->assertSee('<div class="invalid-feedback">', false);
    }

    public function test_la_solicitud_de_organizacion_muestra_el_error_en_el_campo(): void
    {
        $this->from(route('solicitudes.formulario'))
            ->followingRedirects()
            ->post(route('solicitudes.enviar'), ['solicitante_correo' => 'no-es-un-correo'])
            ->assertSee('<div class="invalid-feedback">', false)
            ->assertSee('id="solicitante_correo"', false);
    }
}
