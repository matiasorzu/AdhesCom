<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProxyConfiableTest extends TestCase
{
    private const HTTPS_DEL_TUNEL = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'tunel.example.com', 'X-Forwarded-Port' => '443'];

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_prueba-proxy', fn () => request()->isSecure() ? url('/') : 'inseguro');
    }

    public function test_confia_en_el_tunel_que_llega_desde_localhost(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/_prueba-proxy', self::HTTPS_DEL_TUNEL)
            ->assertContent('https://tunel.example.com');
    }

    public function test_ignora_los_encabezados_de_cualquier_otra_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.0.50'])
            ->get('/_prueba-proxy', self::HTTPS_DEL_TUNEL)
            ->assertContent('inseguro');
    }
}
