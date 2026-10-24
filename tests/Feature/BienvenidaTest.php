<?php

namespace Tests\Feature;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class BienvenidaTest extends TestCase
{
    public function test_la_ruta_raiz_muestra_la_bienvenida(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('bienvenida')
            ->assertSee('Sistema de gestión de adhesiones comunitarias.')
            ->assertSee('name="viewport"', false);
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
