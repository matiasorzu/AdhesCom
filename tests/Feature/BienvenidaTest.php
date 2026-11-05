<?php

namespace Tests\Feature;

use App\Models\Adhesion;
use App\Models\Organizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Página principal informativa: no lista adhesiones, cada una se accede solo por su enlace.
 */
class BienvenidaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_raiz_responde_sin_sesion_con_la_pagina_informativa(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('bienvenida')
            ->assertSee('Las adhesiones no son rifas ni juegos de azar.')
            ->assertSee('Cómo funciona')
            ->assertSee('Si querés colaborar con una adhesión, usá el enlace que te compartió la organización.')
            ->assertSee('Universidad Autónoma de Encarnación')
            ->assertSee('name="viewport"', false);

        $this->assertGuest();
    }

    public function test_enlaza_la_solicitud_de_alta_y_el_ingreso(): void
    {
        $this->get('/')
            ->assertSee('href="'.route('solicitudes.formulario').'" class="btn btn-primary btn-lg">Solicitar alta de organización</a>', false)
            ->assertSee('href="'.route('login').'" class="btn btn-link">Ingresar</a>', false);
    }

    public function test_no_muestra_adhesiones_aunque_haya_vigentes(): void
    {
        $adhesion = $this->adhesionVigente();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Pollada solidaria')
            ->assertDontSee('Club Deportivo Sur')
            ->assertDontSee($adhesion->codigo_publico);
    }

    public function test_un_parametro_de_busqueda_no_cambia_el_contenido(): void
    {
        $this->adhesionVigente();

        $this->assertSame(
            $this->get('/')->assertOk()->getContent(),
            $this->get('/?q=pollada')->assertOk()->getContent(),
        );
    }

    public function test_la_adhesion_se_sigue_accediendo_por_su_enlace(): void
    {
        $adhesion = $this->adhesionVigente();

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))->assertOk()->assertSee('Pollada solidaria');
        $this->get(route('publico.avance', $adhesion->codigo_publico))->assertOk()->assertSee('Pollada solidaria');
    }

    public function test_el_layout_muestra_el_mensaje_de_exito(): void
    {
        $this->withSession(['exito' => 'Operación realizada.'])
            ->get('/')
            ->assertSee('Operación realizada.');
    }

    public function test_el_layout_muestra_los_errores_de_validacion(): void
    {
        $errores = (new ViewErrorBag)->put('default', new MessageBag(['campo' => 'El campo es obligatorio.']));

        $this->withSession(['errors' => $errores])
            ->get('/')
            ->assertSee('Revisá los siguientes errores:')
            ->assertSee('El campo es obligatorio.');
    }

    private function adhesionVigente(): Adhesion
    {
        $organizacion = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Club Deportivo Sur']);

        return Adhesion::factory()->vigente()->for($organizacion)->create(['motivo' => 'Pollada solidaria']);
    }
}
