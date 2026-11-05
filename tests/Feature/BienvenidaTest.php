<?php

namespace Tests\Feature;

use App\Models\Adhesion;
use App\Models\Organizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class BienvenidaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_raiz_muestra_la_bienvenida(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('bienvenida')
            ->assertSee('Sistema de gestión de adhesiones comunitarias.')
            ->assertSee('Por ahora no hay adhesiones abiertas.')
            ->assertSee('name="viewport"', false);
    }

    public function test_lista_solo_las_adhesiones_abiertas_de_organizaciones_aprobadas(): void
    {
        $aprobada = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Club Deportivo Sur']);
        $abierta = Adhesion::factory()->vigente()->for($aprobada)->create(['motivo' => 'Pollada solidaria']);
        Adhesion::factory()->for($aprobada)->create(['motivo' => 'Todavía no empezó', 'fecha_inicio' => now()->addDay(), 'fecha_fin' => now()->addMonth()]);
        Adhesion::factory()->for($aprobada)->create(['motivo' => 'Ya terminó', 'fecha_inicio' => now()->subMonth(), 'fecha_fin' => now()->subDay()]);
        Adhesion::factory()->vigente()->for(Organizacion::factory()->create(['estado' => 'pendiente']))->create(['motivo' => 'De una organización pendiente']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Club Deportivo Sur')
            ->assertSee('Pollada solidaria')
            ->assertSee('href="'.route('publico.adhesion', $abierta->codigo_publico).'"', false)
            ->assertSee('href="'.route('publico.avance', $abierta->codigo_publico).'"', false)
            ->assertDontSee('Todavía no empezó')
            ->assertDontSee('Ya terminó')
            ->assertDontSee('De una organización pendiente');
    }

    public function test_busca_por_motivo_o_por_organizacion(): void
    {
        $club = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Club Deportivo Sur']);
        $parroquia = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Parroquia San José']);
        Adhesion::factory()->vigente()->for($club)->create(['motivo' => 'Pollada solidaria']);
        Adhesion::factory()->vigente()->for($parroquia)->create(['motivo' => 'Chipa para la capilla']);

        $this->get('/?q=pollada')->assertSee('Pollada solidaria')->assertDontSee('Chipa para la capilla');
        $this->get('/?q=parroquia')->assertSee('Chipa para la capilla')->assertDontSee('Pollada solidaria');
        $this->get('/?q=inexistente')->assertSee('No hay adhesiones abiertas que coincidan con la búsqueda.');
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
}
