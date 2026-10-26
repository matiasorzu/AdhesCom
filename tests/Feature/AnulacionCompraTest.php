<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\Unidad;
use App\Models\User;
use App\Services\AdhesionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnulacionCompraTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    private User $tesorero;

    private Adhesion $adhesion;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Carbon::setTestNow('2026-10-26 15:30:00');

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->tesorero = $this->usuario(Rol::Tesorero);
        $this->adhesion = app(AdhesionService::class)->crear(Adhesion::factory()->vigente()->raw([
            'organizacion_id' => $this->organizacion->id,
            'motivo' => 'Viaje de estudios',
            'cantidad_unidades' => 10,
            'precio_unitario' => 10000,
        ]));
    }

    public function test_el_tesorero_anula_una_compra_vigente(): void
    {
        $compra = $this->comprar([7, 2]);

        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'El comprobante es falso.'])
            ->assertRedirect(route('tesoreria.adhesion', $this->adhesion))
            ->assertSessionHas('exito');

        $compra->refresh();
        $this->assertNotSoftDeleted($compra);
        $this->assertSame('2026-10-26 15:30:00', $compra->anulada_en->format('Y-m-d H:i:s'));
        $this->assertSame($this->tesorero->id, $compra->anulada_por);
        $this->assertSame('El comprobante es falso.', $compra->motivo_anulacion);
        $this->assertSame([2, 7], $compra->unidades_anuladas);
        Storage::disk('local')->assertExists($compra->comprobante);

        foreach ([2, 7] as $numero) {
            $unidad = $this->unidad($numero);
            $this->assertSame(EstadoUnidad::Disponible, $unidad->estado);
            $this->assertNull($unidad->compra_id);
        }
    }

    public static function motivosInvalidos(): array
    {
        return [
            'sin motivo' => [''],
            'solo espacios' => ['   '],
            'más de 500 caracteres' => [str_repeat('a', 501)],
        ];
    }

    #[DataProvider('motivosInvalidos')]
    public function test_anular_sin_motivo_o_con_mas_de_500_caracteres_es_rechazado(string $motivo): void
    {
        $compra = $this->comprar([1]);

        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => $motivo])
            ->assertSessionHasErrors('motivo');

        $this->assertSinAnular($compra, [1]);
    }

    public function test_un_motivo_de_500_caracteres_se_acepta(): void
    {
        $compra = $this->comprar([1]);

        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => str_repeat('a', 500)])
            ->assertSessionHasNoErrors();

        $this->assertTrue($compra->fresh()->estaAnulada());
    }

    public function test_anular_una_compra_ya_retirada_es_rechazado_y_nada_cambia(): void
    {
        $compra = $this->comprar([1, 2]);
        $this->actingAs($this->usuario(Rol::EncargadoRetiro))->post(route('retiro.confirmar'), ['codigo' => $compra->codigo_qr]);

        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'Otro motivo'])
            ->assertSessionHasErrors(['compra' => 'No se puede anular una compra ya retirada.']);

        $compra->refresh();
        $this->assertFalse($compra->estaAnulada());
        $this->assertNull($compra->motivo_anulacion);
        $this->assertNull($compra->unidades_anuladas);
        foreach ([1, 2] as $numero) {
            $this->assertSame(EstadoUnidad::Retirada, $this->unidad($numero)->estado);
            $this->assertSame($compra->id, $this->unidad($numero)->compra_id);
        }
    }

    public function test_anular_dos_veces_la_misma_compra_es_rechazado(): void
    {
        $compra = $this->comprar([3]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'Primero']);

        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'Segundo'])
            ->assertSessionHasErrors(['compra' => 'Esta compra ya fue anulada.']);

        $this->assertSame('Primero', $compra->fresh()->motivo_anulacion);
        $this->assertSame([3], $compra->fresh()->unidades_anuladas);
    }

    public function test_otros_roles_reciben_403_y_un_tesorero_de_otra_organizacion_404(): void
    {
        $compra = $this->comprar([1]);

        foreach ([Rol::AdministradorOrganizacion, Rol::EncargadoRetiro, Rol::AdministradorPlataforma] as $rol) {
            $this->actingAs($this->usuario($rol))->post(route('tesoreria.anular', $compra), ['motivo' => 'x'])
                ->assertForbidden();
        }

        $otroTesorero = User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]);
        $this->actingAs($otroTesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'x'])
            ->assertNotFound();

        $this->assertSinAnular($compra, [1]);
    }

    public function test_tras_anular_otra_persona_puede_reservar_y_comprar_esas_unidades(): void
    {
        $anulada = $this->comprar([4, 5]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $anulada), ['motivo' => 'Comprobante falso']);

        $nueva = $this->comprar([4, 5], 'Beto Gómez');

        $this->assertNotSame($anulada->id, $nueva->id);
        $this->assertSame('Beto Gómez', $nueva->nombre);
        foreach ([4, 5] as $numero) {
            $this->assertSame(EstadoUnidad::Vendida, $this->unidad($numero)->estado);
            $this->assertSame($nueva->id, $this->unidad($numero)->compra_id);
        }
        $this->assertSame([4, 5], $anulada->fresh()->unidades_anuladas);
    }

    public function test_tras_anular_el_retiro_del_qr_es_rechazado_sin_mostrar_el_motivo(): void
    {
        $compra = $this->comprar([1, 2]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'Transferencia inexistente']);
        $encargado = $this->usuario(Rol::EncargadoRetiro);

        foreach (['retiro.consultar', 'retiro.confirmar'] as $ruta) {
            $this->actingAs($encargado)->post(route($ruta), ['codigo' => $compra->codigo_qr])
                ->assertOk()
                ->assertSee('alert-danger', false)
                ->assertSee('Esta compra fue anulada y no puede retirarse.')
                ->assertDontSee('Transferencia inexistente')
                ->assertDontSee('Ana Pérez')
                ->assertDontSee('Confirmar entrega');
        }

        $this->assertNull($compra->fresh()->retirada_en);
        $this->assertSame(EstadoUnidad::Disponible, $this->unidad(1)->estado);
    }

    public function test_la_pagina_publica_de_la_compra_anulada_muestra_el_motivo_y_no_el_qr(): void
    {
        $compra = $this->comprar([7, 2]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $compra), ['motivo' => 'El comprobante <b>no</b> corresponde.']);
        auth()->logout();

        // No hay una ruta aparte para descargar el QR: la descarga es un enlace data: en esta página.
        $this->get(route('publico.compra', $compra->codigo_qr))
            ->assertOk()
            ->assertSee('Compra anulada')
            ->assertSee('26/10/2026 a las 15:30')
            ->assertSee('El comprobante &lt;b&gt;no&lt;/b&gt; corresponde.', false)
            ->assertSeeInOrder(['Unidades que tenía', '2', '7'])
            ->assertSee('volvieron a estar disponibles')
            ->assertDontSee('<svg', false)
            ->assertDontSee('Descargar QR')
            ->assertDontSee('data:image/svg', false);
    }

    /**
     * Compra por el flujo público, sin sesión iniciada.
     *
     * @param  array<int>  $numeros
     */
    private function comprar(array $numeros, string $nombre = 'Ana Pérez'): Compra
    {
        auth()->logout();

        $this->post(route('publico.reservar', $this->adhesion->codigo_publico), ['numeros' => $numeros]);
        $this->post(route('publico.confirmar', $this->adhesion->codigo_publico), [
            'nombre' => $nombre,
            'telefono' => '0981000000',
            'correo' => 'comprador@example.com',
            // create() en vez de image(): image() necesita la extensión GD.
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return Compra::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<int>  $numeros
     */
    private function assertSinAnular(Compra $compra, array $numeros): void
    {
        $compra->refresh();
        $this->assertFalse($compra->estaAnulada());
        $this->assertNull($compra->anulada_por);
        $this->assertNull($compra->motivo_anulacion);
        $this->assertNull($compra->unidades_anuladas);

        foreach ($numeros as $numero) {
            $this->assertSame(EstadoUnidad::Vendida, $this->unidad($numero)->estado);
            $this->assertSame($compra->id, $this->unidad($numero)->compra_id);
        }
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
    }

    private function unidad(int $numero): Unidad
    {
        return Unidad::withoutGlobalScopes()->where('adhesion_id', $this->adhesion->id)->where('numero', $numero)->firstOrFail();
    }
}
