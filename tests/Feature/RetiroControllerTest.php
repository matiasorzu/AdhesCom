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

        $this->assertFalse($compra->fresh()->estaRetirada());
    }

    public function test_un_qr_invalido_muestra_el_error_en_rojo(): void
    {
        $this->actingAs($this->encargado)->post('/retiro/consultar', ['codigo' => 'no-existe'])
            ->assertOk()
            ->assertSee('alert-danger', false)
            ->assertSee('El código QR no es válido.')
            ->assertDontSee('Confirmar entrega');
    }

    public function test_un_qr_de_otra_organizacion_se_ve_igual_que_uno_inexistente(): void
    {
        $otra = Organizacion::factory()->create(['estado' => 'aprobada']);
        $ajena = $this->compraVendida([1], $otra);

        $this->actingAs($this->encargado)->post('/retiro/consultar', ['codigo' => $ajena->codigo_qr])
            ->assertSee('alert-danger', false)
            ->assertSee('El código QR no es válido.')
            ->assertDontSee('Viaje de estudios');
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
            ->assertSee('Validar otro código');

        $this->assertTrue($compra->fresh()->estaRetirada());
        $this->assertTrue(Unidad::withoutGlobalScopes()->where('compra_id', $compra->id)->get()
            ->every(fn (Unidad $u) => $u->estado === EstadoUnidad::Retirada));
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
}
