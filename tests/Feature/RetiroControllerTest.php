<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RetiroControllerTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    private User $encargado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->encargado = User::factory()->create(['rol' => Rol::EncargadoRetiro, 'organizacion_id' => $this->organizacion->id]);
    }

    public function test_solo_el_encargado_de_retiro_entra(): void
    {
        foreach (Rol::cases() as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
            $esperado = $rol === Rol::EncargadoRetiro ? 200 : 403;

            $this->actingAs($usuario)->get('/retiro')->assertStatus($esperado);
            $this->actingAs($usuario)->post('/retiro/consultar', ['codigo' => 'x'])->assertStatus($esperado);
            $this->actingAs($usuario)->post('/retiro/confirmar', ['codigo' => 'x'])->assertStatus($esperado);
        }
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/retiro')->assertRedirect('/login');
        $this->post('/retiro/consultar', ['codigo' => 'x'])->assertRedirect('/login');
    }

    public function test_el_formulario_tiene_un_campo_con_autofocus(): void
    {
        $this->actingAs($this->encargado)->get('/retiro')
            ->assertOk()
            ->assertSee('name="codigo"', false)
            ->assertSee('autofocus', false);
    }

    public function test_el_formulario_ofrece_escanear_con_la_camara_sin_quitar_el_ingreso_manual(): void
    {
        $this->actingAs($this->encargado)->get('/retiro')
            ->assertOk()
            ->assertSee('id="boton-escanear"', false)
            ->assertSee('Escanear con la cámara')
            ->assertSee('id="video-escaner"', false)
            ->assertSee('Consultar');
    }

    public function test_un_qr_valido_muestra_la_compra_sin_datos_del_adherente(): void
    {
        $compra = $this->compraVendida([7, 2]);

        $this->actingAs($this->encargado)->post('/retiro/consultar', ['codigo' => $compra->codigo_qr])
            ->assertOk()
            ->assertSee('border-success', false)
            ->assertSee('Viaje de estudios')
            ->assertSeeInOrder(['Cantidad de unidades', '2', 'Números', '2', '7'])
            ->assertSee('Confirmar entrega')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('0981123456')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('comprobantes/');

        $this->assertSinCambios($compra);
    }

    public function test_un_qr_invalido_muestra_el_error_en_rojo_sin_modificar_nada(): void
    {
        $compra = $this->compraVendida([1]);

        foreach (['/retiro/consultar', '/retiro/confirmar'] as $ruta) {
            $this->actingAs($this->encargado)->post($ruta, ['codigo' => 'no-existe'])
                ->assertOk()
                ->assertSee('alert-danger', false)
                ->assertSee('El código QR no es válido.')
                ->assertDontSee('Confirmar entrega');
        }

        $this->assertSinCambios($compra);
    }

    public function test_un_qr_de_otra_organizacion_se_ve_igual_que_uno_inexistente(): void
    {
        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        $ajena = $this->compraVendida([1], $otra);

        foreach (['/retiro/consultar', '/retiro/confirmar'] as $ruta) {
            $deOtra = $this->actingAs($this->encargado)->post($ruta, ['codigo' => $ajena->codigo_qr]);
            $inexistente = $this->post($ruta, ['codigo' => 'no-existe']);

            $deOtra->assertSee('alert-danger', false)->assertDontSee('Viaje de estudios');
            $this->assertStringContainsString('El código QR no es válido.', $this->mensajeDeAlerta($inexistente->getContent()));
            $this->assertSame($this->mensajeDeAlerta($inexistente->getContent()), $this->mensajeDeAlerta($deOtra->getContent()));
        }

        $this->assertSinCambios($ajena);
    }

    public function test_una_compra_con_una_unidad_no_vendida_no_se_confirma(): void
    {
        $compra = $this->compraVendida([1, 2]);
        Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->where('numero', 2)
            ->update(['estado' => EstadoUnidad::Disponible->value]);

        $this->actingAs($this->encargado)->post('/retiro/confirmar', ['codigo' => $compra->codigo_qr])
            ->assertSee('alert-danger', false)
            ->assertSee('Las unidades de esta compra no están en condiciones de retirarse.');

        $this->assertNull($compra->fresh()->retirada_en);
        $this->assertSame(EstadoUnidad::Vendida, Unidad::withoutGlobalScopes()
            ->where('compra_id', $compra->id)->where('numero', 1)->first()->estado);
    }

    public function test_el_codigo_vacio_se_rechaza(): void
    {
        $this->actingAs($this->encargado)->from('/retiro')->post('/retiro/consultar', ['codigo' => ''])
            ->assertRedirect('/retiro')
            ->assertSessionHasErrors(['codigo' => 'Ingresá o escaneá el código del QR.']);
    }

    public function test_confirmar_registra_la_entrega_y_muestra_la_fecha(): void
    {
        Carbon::setTestNow('2026-10-26 15:30:00');
        $compra = $this->compraVendida([1, 2]);

        $this->actingAs($this->encargado)->post('/retiro/confirmar', ['codigo' => $compra->codigo_qr])
            ->assertOk()
            ->assertSee('alert-success', false)
            ->assertSee('Entrega registrada')
            ->assertSee('26/10/2026')
            ->assertSee('15:30')
            ->assertSee('Validar otro código')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('0981123456')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('comprobantes/');

        $compra->refresh();
        $this->assertSame('2026-10-26 15:30:00', $compra->retirada_en->format('Y-m-d H:i:s'));
        $this->assertSame($this->encargado->id, $compra->retirada_por);
        $this->assertTrue(Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->get()
            ->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Retirada));
    }

    public function test_confirmar_dos_veces_seguidas_solo_tiene_efecto_la_primera(): void
    {
        Carbon::setTestNow('2026-10-26 15:30:00');
        $compra = $this->compraVendida([1, 2]);
        $otroEncargado = User::factory()->create(['rol' => Rol::EncargadoRetiro, 'organizacion_id' => $this->organizacion->id]);

        $this->actingAs($this->encargado)->post('/retiro/confirmar', ['codigo' => $compra->codigo_qr])
            ->assertSee('Entrega registrada');

        Carbon::setTestNow('2026-10-26 15:31:00');
        $this->actingAs($otroEncargado)->post('/retiro/confirmar', ['codigo' => $compra->codigo_qr])
            ->assertSee('alert-warning', false)
            ->assertDontSee('Entrega registrada');

        $compra->refresh();
        $this->assertSame('2026-10-26 15:30:00', $compra->retirada_en->format('Y-m-d H:i:s'));
        $this->assertSame($this->encargado->id, $compra->retirada_por);
        $this->assertTrue(Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->get()
            ->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Retirada && $u->updated_by === $this->encargado->id));
    }

    public function test_un_qr_ya_utilizado_muestra_la_fecha_original_en_amarillo(): void
    {
        Carbon::setTestNow('2026-10-26 15:30:00');
        $compra = $this->compraVendida([1]);
        $this->actingAs($this->encargado)->post('/retiro/confirmar', ['codigo' => $compra->codigo_qr]);

        Carbon::setTestNow('2026-10-27 09:00:00');

        foreach (['/retiro/consultar', '/retiro/confirmar'] as $ruta) {
            $this->post($ruta, ['codigo' => $compra->codigo_qr])
                ->assertOk()
                ->assertSee('alert-warning', false)
                ->assertSee('Ya retirado')
                ->assertSee('26/10/2026 a las 15:30')
                ->assertDontSee('Confirmar entrega');
        }

        $this->assertSame('2026-10-26 15:30:00', $compra->fresh()->retirada_en->format('Y-m-d H:i:s'));
    }

    public function test_tiene_limite_de_30_solicitudes_por_minuto(): void
    {
        $this->actingAs($this->encargado);

        for ($i = 0; $i < 30; $i++) {
            $this->get('/retiro')->assertOk();
        }

        $this->get('/retiro')->assertTooManyRequests();
    }

    /**
     * @param  array<int>  $numeros
     */
    private function compraVendida(array $numeros, ?Organizacion $organizacion = null): Compra
    {
        $organizacion ??= $this->organizacion;
        $adhesion = Adhesion::factory()->vigente()->create([
            'organizacion_id' => $organizacion->id,
            'motivo' => 'Viaje de estudios',
            'cantidad_unidades' => 10,
        ]);

        $compra = Compra::create([
            'organizacion_id' => $organizacion->id,
            'adhesion_id' => $adhesion->id,
            'nombre' => 'Ana Pérez',
            'telefono' => '0981123456',
            'correo' => 'ana@example.com',
            'comprobante' => 'comprobantes/prueba.jpg',
            'codigo_qr' => str()->random(40),
            'confirmada_en' => now(),
        ]);

        foreach ($numeros as $numero) {
            Unidad::factory()->create([
                'adhesion_id' => $adhesion->id,
                'numero' => $numero,
                'estado' => EstadoUnidad::Vendida,
            ])->forceFill(['compra_id' => $compra->id])->save();
        }

        return $compra;
    }

    private function assertSinCambios(Compra $compra): void
    {
        $compra->refresh();
        $this->assertNull($compra->retirada_en);
        $this->assertNull($compra->retirada_por);
        $this->assertTrue(Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->get()
            ->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Vendida));
    }

    private function mensajeDeAlerta(string $html): string
    {
        preg_match('/<div class="alert [^"]*"[^>]*>(.*?)<\/div>/s', $html, $coincidencia);

        return trim(strip_tags($coincidencia[1] ?? ''));
    }
}
