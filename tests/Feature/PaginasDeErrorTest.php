<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaginasDeErrorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_prueba-error/{codigo}', fn (int $codigo) => abort($codigo));
    }

    public static function errores(): array
    {
        return [
            'acceso denegado' => [403, 'Acceso denegado'],
            'no encontrada' => [404, 'Página no encontrada'],
            'formulario vencido' => [419, 'La página venció'],
            'demasiados intentos' => [429, 'Demasiados intentos'],
        ];
    }

    #[DataProvider('errores')]
    public function test_cada_error_tiene_su_pagina_en_espanol(int $codigo, string $titulo): void
    {
        $this->get("/_prueba-error/{$codigo}")->assertStatus($codigo)->assertSee($titulo);
    }

    public function test_una_ruta_inexistente_muestra_la_pagina_404_en_espanol(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Página no encontrada')->assertSee('href="'.url('/').'"', false);
    }

    public function test_con_sesion_volver_al_inicio_lleva_al_panel(): void
    {
        $this->actingAs(User::factory()->create(['rol' => Rol::Tesorero]))
            ->get('/_prueba-error/404')
            ->assertSee('href="'.route('panel').'" class="btn btn-primary"', false);
    }
}
