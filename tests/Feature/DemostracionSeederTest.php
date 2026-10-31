<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\EstadoUnidad;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Organizacion;
use App\Models\RegistroOperacion;
use App\Models\Unidad;
use App\Models\User;
use Database\Seeders\DemostracionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemostracionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_crea_una_adhesion_abierta_y_otra_cerrada_por_fecha_en_la_organizacion_a(): void
    {
        $this->seed(DemostracionSeeder::class);

        $organizacionA = Organizacion::where('nombre', 'Organización de ejemplo A')->first();
        $adhesiones = Adhesion::withoutGlobalScopes()->get();
        $this->assertCount(2, $adhesiones);
        $this->assertTrue($adhesiones->every(fn (Adhesion $adhesion) => $adhesion->organizacion_id === $organizacionA->id));

        [$abierta, $cerrada] = $this->adhesiones();
        $this->assertTrue($abierta->estaVigente());
        $this->assertFalse($cerrada->estaVigente());
        $this->assertTrue($cerrada->fecha_fin->isPast());

        $this->assertNull(Auth::user());
    }

    public function test_la_abierta_tiene_compras_confirmadas_una_anulada_y_una_retirada(): void
    {
        $this->seed(DemostracionSeeder::class);
        [$abierta] = $this->adhesiones();

        $compras = Compra::withoutGlobalScopes()->where('adhesion_id', $abierta->id)->get();
        $this->assertCount(4, $compras);
        $this->assertCount(2, $compras->filter(fn (Compra $compra) => ! $compra->estaAnulada() && ! $compra->estaRetirada()));

        $anulada = $compras->first(fn (Compra $compra) => $compra->estaAnulada());
        $this->assertSame([7], $anulada->unidades_anuladas);
        $this->assertSame(User::where('email', 'tesorero.a@example.test')->value('id'), $anulada->anulada_por);

        $retirada = $compras->first(fn (Compra $compra) => $compra->estaRetirada());
        $this->assertSame(User::where('email', 'retiro.a@example.test')->value('id'), $retirada->retirada_por);

        $unidades = Unidad::withoutGlobalScopes()->where('adhesion_id', $abierta->id);
        $this->assertSame(5, (clone $unidades)->where('estado', EstadoUnidad::Vendida->value)->count());
        $this->assertSame(3, (clone $unidades)->where('estado', EstadoUnidad::Retirada->value)->count());
        $this->assertSame(EstadoUnidad::Disponible, (clone $unidades)->where('numero', 7)->first()->estado);
    }

    public function test_la_cerrada_tiene_compras_y_una_unidad_extraordinaria(): void
    {
        $this->seed(DemostracionSeeder::class);
        [, $cerrada] = $this->adhesiones();

        $this->assertSame(2, Compra::withoutGlobalScopes()->where('adhesion_id', $cerrada->id)->count());

        $extraordinaria = Unidad::withoutGlobalScopes()->where('adhesion_id', $cerrada->id)->where('estado', EstadoUnidad::Extraordinaria->value)->sole();
        $this->assertSame($cerrada->cantidad_unidades + 1, $extraordinaria->numero);
        $this->assertNull($extraordinaria->compra_id);
    }

    public function test_la_bitacora_la_generan_los_servicios_con_el_usuario_de_cada_operacion(): void
    {
        $this->seed(DemostracionSeeder::class);

        $usuario = fn (string $email) => User::where('email', $email)->value('id');
        $esperado = [
            AccionBitacora::AdhesionCreada->value => [2, $usuario('admin.a@example.test')],
            AccionBitacora::CompraConfirmada->value => [6, null],
            AccionBitacora::CompraAnulada->value => [1, $usuario('tesorero.a@example.test')],
            AccionBitacora::RetiroConfirmado->value => [1, $usuario('retiro.a@example.test')],
            AccionBitacora::UnidadExtraordinariaRegistrada->value => [1, $usuario('tesorero.a@example.test')],
        ];

        $registros = RegistroOperacion::withoutGlobalScopes()->get();
        $this->assertCount(11, $registros);

        foreach ($esperado as $accion => [$cantidad, $userId]) {
            $deLaAccion = $registros->filter(fn (RegistroOperacion $registro) => $registro->accion->value === $accion);
            $this->assertCount($cantidad, $deLaAccion, $accion);
            $this->assertTrue($deLaAccion->every(fn (RegistroOperacion $registro) => $registro->user_id === $userId), $accion);
        }

        $organizacionA = Organizacion::where('nombre', 'Organización de ejemplo A')->value('id');
        $this->assertTrue($registros->every(fn (RegistroOperacion $registro) => $registro->organizacion_id === $organizacionA));
    }

    public function test_usa_solo_datos_ficticios_y_guarda_los_comprobantes(): void
    {
        $this->seed(DemostracionSeeder::class);

        $compras = Compra::withoutGlobalScopes()->get();
        $this->assertTrue($compras->every(fn (Compra $compra) => str_ends_with($compra->correo, '@example.test')));
        $this->assertTrue($compras->every(fn (Compra $compra) => str_starts_with($compra->nombre, 'Adherente de ejemplo')));
        $this->assertSame(0, User::where('email', 'not like', '%@example.test')->count());

        foreach ($compras as $compra) {
            Storage::disk('local')->assertExists($compra->comprobante);
            $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($compra->comprobante));
        }
    }

    public function test_no_duplica_si_se_ejecuta_dos_veces(): void
    {
        $this->seed(DemostracionSeeder::class);
        $this->seed(DemostracionSeeder::class);

        $this->assertSame(2, Adhesion::withoutGlobalScopes()->count());
        $this->assertSame(6, Compra::withoutGlobalScopes()->count());
    }

    public function test_no_crea_datos_fuera_de_local_y_testing(): void
    {
        $this->app['env'] = 'production';

        (new DemostracionSeeder)->run();

        $this->assertSame(0, Adhesion::withoutGlobalScopes()->count());
        $this->assertSame(0, User::count());
    }

    /**
     * @return array{0: Adhesion, 1: Adhesion}
     */
    private function adhesiones(): array
    {
        return [
            Adhesion::withoutGlobalScopes()->where('motivo', 'Demostración: almuerzo solidario')->sole(),
            Adhesion::withoutGlobalScopes()->where('motivo', 'Demostración: venta de empanadas')->sole(),
        ];
    }
}
