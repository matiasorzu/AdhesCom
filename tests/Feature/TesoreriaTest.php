<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Enums\Rol;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\AdhesionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TesoreriaTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    private User $tesorero;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
        $this->tesorero = $this->usuario(Rol::Tesorero);
    }

    public function test_registrar_extraordinarias_crea_los_numeros_siguientes_sin_compra(): void
    {
        $adhesion = $this->adhesion(50);

        $this->actingAs($this->tesorero)->post(route('tesoreria.extraordinaria', $adhesion))
            ->assertRedirect(route('tesoreria.adhesion', $adhesion))
            ->assertSessionHas('exito', 'Unidad extraordinaria N.º 51 registrada.');
        $this->actingAs($this->tesorero)->post(route('tesoreria.extraordinaria', $adhesion))
            ->assertSessionHas('exito', 'Unidad extraordinaria N.º 52 registrada.');

        $extraordinarias = $adhesion->unidades()->where('estado', EstadoUnidad::Extraordinaria->value)->orderBy('numero')->get();
        $this->assertSame([51, 52], $extraordinarias->pluck('numero')->all());
        foreach ($extraordinarias as $unidad) {
            $this->assertNull($unidad->compra_id);
            $this->assertSame($this->organizacion->id, $unidad->organizacion_id);
            $this->assertSame($this->tesorero->id, $unidad->created_by);
        }
        $this->assertSame(50, $adhesion->fresh()->cantidad_unidades);
        $this->assertSame(0, Compra::withoutGlobalScopes()->count());
    }

    public function test_con_una_extraordinaria_la_adhesion_ya_no_se_edita_ni_elimina(): void
    {
        $adhesion = $this->adhesion(5);
        $this->actingAs($this->tesorero)->post(route('tesoreria.extraordinaria', $adhesion));
        $administrador = $this->usuario(Rol::AdministradorOrganizacion);

        $this->actingAs($administrador)->get(route('adhesiones.edit', $adhesion))->assertSessionHasErrors('adhesion');
        $this->actingAs($administrador)->put(route('adhesiones.update', $adhesion), ['motivo' => 'Otro'])->assertSessionHasErrors();
        $this->actingAs($administrador)->delete(route('adhesiones.destroy', $adhesion))->assertSessionHasErrors('adhesion');

        $this->assertNotSoftDeleted($adhesion);
        $this->assertSame('Viaje de estudios', $adhesion->fresh()->motivo);
    }

    public function test_solo_el_tesorero_registra_extraordinarias(): void
    {
        $adhesion = $this->adhesion(5);

        foreach ([Rol::AdministradorOrganizacion, Rol::EncargadoRetiro, Rol::AdministradorPlataforma] as $rol) {
            $this->actingAs($this->usuario($rol))->post(route('tesoreria.extraordinaria', $adhesion))->assertForbidden();
        }
        $this->actingAs($this->tesoreroDeOtraOrganizacion())->post(route('tesoreria.extraordinaria', $adhesion))->assertNotFound();
        auth()->logout();
        $this->post(route('tesoreria.extraordinaria', $adhesion))->assertRedirect('/login');

        $this->assertSame(5, $adhesion->unidades()->withoutGlobalScopes()->count());
    }

    public function test_el_total_recaudado_cuenta_vendidas_y_retiradas_sin_extraordinarias_ni_anuladas(): void
    {
        $adhesion = $this->adhesion(10, 10000);
        $this->comprar($adhesion, [1, 2]);
        $retirada = $this->comprar($adhesion, [3]);
        $anulada = $this->comprar($adhesion, [4, 5]);
        $this->actingAs($this->usuario(Rol::EncargadoRetiro))->post(route('retiro.confirmar'), ['codigo' => $retirada->codigo_qr]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $anulada), ['motivo' => 'Comprobante falso']);
        $this->actingAs($this->tesorero)->post(route('tesoreria.extraordinaria', $adhesion));
        // Una reserva vencida no es una venta; una vigente tampoco.
        $adhesion->unidades()->where('numero', 6)->update(['estado' => EstadoUnidad::Reservada->value, 'reservada_hasta' => now()->subMinute()]);
        $adhesion->unidades()->where('numero', 7)->update(['estado' => EstadoUnidad::Reservada->value, 'reservada_hasta' => now()->addMinutes(5)]);

        $this->actingAs($this->tesorero)->get(route('tesoreria.index'))
            ->assertOk()
            ->assertViewHas('adhesiones', function (LengthAwarePaginator $adhesiones) {
                $fila = $adhesiones->sole();

                return $fila->vendidas === 2
                    && $fila->retiradas === 1
                    && $fila->extraordinarias === 1
                    && $fila->disponibles === 6
                    && $fila->compras_anuladas === 1;
            })
            ->assertSee('Gs. 30.000')
            ->assertDontSee('Gs. 40.000')
            ->assertDontSee('Gs. 50.000');
    }

    public function test_el_listado_solo_muestra_adhesiones_de_la_organizacion_y_solo_al_tesorero(): void
    {
        $this->adhesion(3);
        $ajena = Adhesion::factory()->vigente()->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'motivo' => 'Kermés ajena',
        ]);

        $this->actingAs($this->tesorero)->get(route('tesoreria.index'))->assertSee('Viaje de estudios')->assertDontSee('Kermés ajena');
        $this->actingAs($this->tesorero)->get(route('tesoreria.adhesion', $ajena))->assertNotFound();

        foreach ([Rol::AdministradorOrganizacion, Rol::EncargadoRetiro, Rol::AdministradorPlataforma] as $rol) {
            $this->actingAs($this->usuario($rol))->get(route('tesoreria.index'))->assertForbidden();
        }
    }

    public function test_el_comprobante_solo_lo_ve_el_tesorero_de_la_misma_organizacion(): void
    {
        $adhesion = $this->adhesion(5);
        $compra = $this->comprar($adhesion, [1]);

        $this->actingAs($this->tesorero)->get(route('tesoreria.comprobante', $compra))
            ->assertOk()
            ->assertStreamedContent(Storage::disk('local')->get($compra->comprobante));

        $this->actingAs($this->tesoreroDeOtraOrganizacion())->get(route('tesoreria.comprobante', $compra))->assertNotFound();
        foreach ([Rol::AdministradorOrganizacion, Rol::EncargadoRetiro, Rol::AdministradorPlataforma] as $rol) {
            $this->actingAs($this->usuario($rol))->get(route('tesoreria.comprobante', $compra))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('tesoreria.comprobante', $compra))->assertRedirect('/login');
        // El disco privado no se sirve por /storage/{path} ('serve' => false).
        $this->get('/storage/'.$compra->comprobante)->assertNotFound();
        $this->get('/'.$compra->comprobante)->assertNotFound();
    }

    public function test_el_detalle_muestra_las_compras_y_las_extraordinarias_en_una_seccion_separada(): void
    {
        $adhesion = $this->adhesion(5, 10000);
        $vigente = $this->comprar($adhesion, [1, 2]);
        $anulada = $this->comprar($adhesion, [3]);
        $this->actingAs($this->tesorero)->post(route('tesoreria.anular', $anulada), ['motivo' => 'Comprobante falso']);
        $this->actingAs($this->tesorero)->post(route('tesoreria.extraordinaria', $adhesion));

        $this->actingAs($this->tesorero)->get(route('tesoreria.adhesion', $adhesion))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee('0981000000')
            ->assertSee('comprador@example.com')
            ->assertSee('Gs. 20.000')
            ->assertSee('text-bg-success', false)
            ->assertSee('text-bg-danger', false)
            ->assertSee(route('tesoreria.comprobante', $vigente))
            ->assertSee('id="anular-'.$vigente->id.'"', false)
            ->assertDontSee('id="anular-'.$anulada->id.'"', false)
            ->assertSeeInOrder(['Compras', 'Unidades extraordinarias', 'N.º 6', 'Registrada el']);
    }

    /**
     * Compra por el flujo público, sin sesión iniciada.
     *
     * @param  array<int>  $numeros
     */
    private function comprar(Adhesion $adhesion, array $numeros): Compra
    {
        auth()->logout();

        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => $numeros]);
        $this->post(route('publico.confirmar', $adhesion->codigo_publico), [
            'nombre' => 'Ana Pérez',
            'telefono' => '0981000000',
            'correo' => 'comprador@example.com',
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return Compra::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function adhesion(int $cantidad, int $precio = 5000): Adhesion
    {
        return app(AdhesionService::class)->crear(Adhesion::factory()->vigente()->raw([
            'organizacion_id' => $this->organizacion->id,
            'motivo' => 'Viaje de estudios',
            'cantidad_unidades' => $cantidad,
            'precio_unitario' => $precio,
        ]));
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create(['rol' => $rol, 'organizacion_id' => $this->organizacion->id]);
    }

    private function tesoreroDeOtraOrganizacion(): User
    {
        return User::factory()->create([
            'rol' => Rol::Tesorero,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
        ]);
    }
}
