<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_la_pagina_publica_muestra_la_adhesion_sin_iniciar_sesion(): void
    {
        $adhesion = $this->adhesionConUnidades(3, ['motivo' => 'Viaje de estudios', 'precio_unitario' => 15000]);

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSee('Viaje de estudios')
            ->assertSee('Gs. 15.000')
            ->assertSee('id="unidad-3"', false);
    }

    public function test_un_codigo_inexistente_da_404(): void
    {
        $this->get('/a/noexiste00')->assertNotFound();
    }

    public function test_una_adhesion_eliminada_da_404(): void
    {
        $adhesion = $this->adhesionConUnidades(1);
        $adhesion->delete();

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))->assertNotFound();
    }

    public static function organizacionesNoAprobadas(): array
    {
        return [
            'pendiente' => ['pendiente'],
            'rechazada' => ['rechazada'],
            'suspendida' => ['suspendida'],
        ];
    }

    #[DataProvider('organizacionesNoAprobadas')]
    public function test_si_la_organizacion_no_esta_aprobada_las_paginas_publicas_dan_404(string $estado): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->comprarFlujoCompleto($adhesion, [1]);
        $compra = Compra::withoutGlobalScopes()->sole();

        Organizacion::find($adhesion->organizacion_id)->update(['estado' => $estado]);

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))->assertNotFound();
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [2]])->assertNotFound();
        $this->get(route('publico.comprar', $adhesion->codigo_publico))->assertNotFound();
        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador())->assertNotFound();
        $this->get(route('publico.compra', $compra->codigo_qr))->assertNotFound();

        $this->assertSame(EstadoUnidad::Disponible, $this->unidad($adhesion, 2)->estado);
    }

    public function test_las_unidades_ocupadas_no_se_pueden_elegir_y_no_muestran_datos_del_comprador(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->comprarFlujoCompleto($adhesion, [2]);
        $compra = Compra::withoutGlobalScopes()->sole();

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSee('id="unidad-1"', false)
            ->assertDontSee('id="unidad-2"', false)
            ->assertSee('Unidad 2 ocupada')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('0981000000')
            ->assertDontSee($compra->comprobante)
            ->assertDontSee($compra->codigo_qr);
    }

    public function test_reservar_guarda_el_token_en_la_sesion_y_lleva_al_formulario(): void
    {
        $adhesion = $this->adhesionConUnidades(5);

        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1, 3]])
            ->assertRedirect(route('publico.comprar', $adhesion->codigo_publico))
            ->assertSessionHas("reservas.{$adhesion->id}");

        $this->get(route('publico.comprar', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSee('Total: Gs. '.number_format(2 * $adhesion->precio_unitario, 0, ',', '.'));
    }

    public static function seleccionesInvalidas(): array
    {
        return [
            'ninguna' => [[], 'numeros'],
            'seis' => [['numeros' => [1, 2, 3, 4, 5, 6]], 'numeros'],
            'repetida' => [['numeros' => [1, 1]], 'numeros.1'],
        ];
    }

    #[DataProvider('seleccionesInvalidas')]
    public function test_reservar_valida_la_seleccion(array $datos, string $campo): void
    {
        $adhesion = $this->adhesionConUnidades(6);

        $this->post(route('publico.reservar', $adhesion->codigo_publico), $datos)
            ->assertSessionHasErrors($campo);

        $this->assertSame(0, $this->unidades($adhesion)->where('estado', EstadoUnidad::Reservada->value)->count());
    }

    public function test_si_una_unidad_ya_no_esta_disponible_vuelve_con_un_mensaje(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->unidades($adhesion)->where('numero', 2)->update(['estado' => EstadoUnidad::Vendida->value]);

        $this->from(route('publico.adhesion', $adhesion->codigo_publico))
            ->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1, 2]])
            ->assertRedirect(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertSessionHasErrors(['unidades' => 'Estas unidades ya no están disponibles: 2. Elegí otras e intentá de nuevo.']);

        $this->assertSame(EstadoUnidad::Disponible, $this->unidad($adhesion, 1)->estado);
    }

    public function test_el_formulario_sin_reserva_vuelve_a_la_adhesion(): void
    {
        $adhesion = $this->adhesionConUnidades(3);

        $this->get(route('publico.comprar', $adhesion->codigo_publico))
            ->assertRedirect(route('publico.adhesion', $adhesion->codigo_publico));
    }

    public function test_compra_completa_y_pagina_de_confirmacion_sin_datos_personales(): void
    {
        $adhesion = $this->adhesionConUnidades(5);

        $respuesta = $this->comprarFlujoCompleto($adhesion, [2, 4]);

        $compra = Compra::withoutGlobalScopes()->sole();
        $respuesta->assertRedirect(route('publico.compra', $compra->codigo_qr))
            ->assertSessionMissing("reservas.{$adhesion->id}");
        $this->assertSame(EstadoUnidad::Vendida, $this->unidad($adhesion, 2)->estado);

        $this->get(route('publico.compra', $compra->codigo_qr))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Descargar QR')
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('0981000000')
            ->assertDontSee($compra->comprobante);
    }

    public function test_la_pagina_de_la_compra_pide_guardar_su_enlace_y_permite_copiarlo(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->comprarFlujoCompleto($adhesion, [1]);
        $compra = Compra::withoutGlobalScopes()->sole();

        $this->get(route('publico.compra', $compra->codigo_qr))
            ->assertOk()
            ->assertSee('Guardá este enlace antes de cerrar la página')
            ->assertSee('value="'.route('publico.compra', $compra->codigo_qr).'"', false)
            ->assertSee('id="boton-copiar-enlace"', false);
    }

    public function test_un_codigo_qr_inexistente_da_404(): void
    {
        $this->get('/compra/'.str_repeat('x', 40))->assertNotFound();
    }

    public static function camposObligatorios(): array
    {
        return [
            'sin nombre' => ['nombre'],
            'sin teléfono' => ['telefono'],
            'sin correo' => ['correo'],
            'sin comprobante' => ['comprobante'],
        ];
    }

    #[DataProvider('camposObligatorios')]
    public function test_confirmar_sin_un_dato_obligatorio_es_rechazado(string $campo): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $datos = $this->datosComprador();
        unset($datos[$campo]);

        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $datos)
            ->assertSessionHasErrors($campo);

        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(EstadoUnidad::Reservada, $this->unidad($adhesion, 1)->estado);
    }

    public function test_el_comprobante_debe_ser_imagen_o_pdf_de_hasta_5_mb(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador([
            'comprobante' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ]))->assertSessionHasErrors('comprobante');

        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador([
            'comprobante' => UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf'),
        ]))->assertSessionHasErrors('comprobante');

        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
    }

    public function test_si_la_reserva_vencio_al_confirmar_vuelve_a_la_seleccion_con_el_mensaje(): void
    {
        $adhesion = $this->adhesionConUnidades(3);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $this->travel(11)->minutes();

        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador())
            ->assertRedirect(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertSessionHasErrors(['unidades' => 'Tu reserva venció o ya no es válida. Volvé a elegir las unidades.'])
            ->assertSessionMissing("reservas.{$adhesion->id}");

        $this->assertSame(EstadoUnidad::Disponible, $this->unidad($adhesion, 1)->estado);
        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
    }

    public static function fueraDePeriodo(): array
    {
        return [
            'todavía no empezó' => [now()->addDay()->toDateTimeString(), now()->addMonth()->toDateTimeString()],
            'ya terminó' => [now()->subMonth()->toDateTimeString(), now()->subDay()->toDateTimeString()],
        ];
    }

    #[DataProvider('fueraDePeriodo')]
    public function test_fuera_de_las_fechas_no_se_puede_reservar(string $inicio, string $fin): void
    {
        $adhesion = $this->adhesionConUnidades(3, ['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);

        $this->get(route('publico.adhesion', $adhesion->codigo_publico))
            ->assertOk()
            ->assertSee('no está abierta');

        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]])
            ->assertSessionHasErrors('unidades');

        $this->assertSame(EstadoUnidad::Disponible, $this->unidad($adhesion, 1)->estado);
    }

    public function test_si_la_adhesion_termina_antes_de_confirmar_no_se_puede_comprar(): void
    {
        $adhesion = $this->adhesionConUnidades(3, ['fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addMinutes(5)]);
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]]);

        $this->travel(6)->minutes();

        $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador())
            ->assertSessionHasErrors('unidades');

        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
    }

    public function test_las_rutas_que_escriben_permiten_10_solicitudes_por_minuto_por_ip(): void
    {
        $adhesion = $this->adhesionConUnidades(3);

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('publico.reservar', $adhesion->codigo_publico), [])->assertStatus(302);
        }

        $this->post(route('publico.reservar', $adhesion->codigo_publico), [])->assertStatus(429);
    }

    public function test_un_tesorero_de_otra_organizacion_puede_comprar_y_la_compra_queda_en_la_organizacion_de_la_adhesion(): void
    {
        $tesoreroA = $this->tesoreroDeOtraOrganizacion();
        $adhesionB = $this->adhesionConUnidades(3);
        $this->actingAs($tesoreroA);

        $this->get(route('publico.adhesion', $adhesionB->codigo_publico))->assertOk();
        $this->comprarFlujoCompleto($adhesionB, [1])->assertRedirect();

        $compra = Compra::withoutGlobalScopes()->sole();
        $this->assertSame($adhesionB->organizacion_id, $compra->organizacion_id);
        $this->assertNotSame($tesoreroA->organizacion_id, $compra->organizacion_id);
        $this->get(route('publico.compra', $compra->codigo_qr))->assertOk();
    }

    public function test_esa_compra_no_aparece_en_las_consultas_de_un_usuario_de_la_otra_organizacion(): void
    {
        $tesoreroA = $this->tesoreroDeOtraOrganizacion();
        $adhesionB = $this->adhesionConUnidades(3);
        $this->comprarFlujoCompleto($adhesionB, [1]);
        $compra = Compra::withoutGlobalScopes()->sole();

        $this->actingAs($tesoreroA);
        $this->assertSame(0, Compra::count());
        $this->assertNull(Compra::find($compra->id));
        $this->assertSame(0, Unidad::where('compra_id', $compra->id)->count());

        $tesoreroB = User::factory()->create(['rol' => Rol::Tesorero, 'organizacion_id' => $adhesionB->organizacion_id]);
        $this->actingAs($tesoreroB);
        $this->assertTrue(Compra::find($compra->id)->is($compra));
    }

    private function comprarFlujoCompleto(Adhesion $adhesion, array $numeros)
    {
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => $numeros]);

        return $this->post(route('publico.confirmar', $adhesion->codigo_publico), $this->datosComprador());
    }

    private function datosComprador(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Ana Pérez',
            'telefono' => '0981000000',
            'correo' => 'ana@example.com',
            // create() en vez de image(): image() necesita la extensión GD.
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        ], $cambios);
    }

    private function tesoreroDeOtraOrganizacion(): User
    {
        return User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]);
    }

    private function adhesionConUnidades(int $cantidad, array $atributos = []): Adhesion
    {
        $adhesion = Adhesion::factory()->vigente()->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'cantidad_unidades' => $cantidad,
            ...$atributos,
        ]);
        foreach (range(1, $cantidad) as $numero) {
            Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => $numero]);
        }

        return $adhesion;
    }

    private function unidades(Adhesion $adhesion): Builder
    {
        return Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id);
    }

    private function unidad(Adhesion $adhesion, int $numero): Unidad
    {
        return $this->unidades($adhesion)->where('numero', $numero)->first();
    }
}
