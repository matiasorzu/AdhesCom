<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Models\Organizacion;
use App\Models\RegistroOperacion;
use App\Models\User;
use App\Services\BitacoraService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class BitacoraServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_el_usuario_autenticado_y_la_entidad(): void
    {
        $organizacion = Organizacion::factory()->create();
        $usuario = User::factory()->create(['organizacion_id' => $organizacion->id]);
        $this->actingAs($usuario);

        $registro = app(BitacoraService::class)->registrar(
            AccionBitacora::UsuarioCreado, 'Usuario creado', $usuario, $organizacion->id,
        );

        $this->assertSame($usuario->id, $registro->user_id);
        $this->assertSame($organizacion->id, $registro->organizacion_id);
        $this->assertSame('User', $registro->entidad_tipo);
        $this->assertSame($usuario->id, $registro->entidad_id);
    }

    public function test_sin_usuario_autenticado_user_id_queda_nulo(): void
    {
        $registro = app(BitacoraService::class)->registrar(AccionBitacora::SolicitudCreada, 'Solicitud creada');

        $this->assertNull($registro->user_id);
        $this->assertNull($registro->organizacion_id);
    }

    public function test_no_toma_la_organizacion_del_usuario_autenticado(): void
    {
        $this->actingAs(User::factory()->create(['organizacion_id' => Organizacion::factory()->create()->id]));

        $registro = app(BitacoraService::class)->registrar(AccionBitacora::SolicitudAprobada, 'Aprobada');

        $this->assertNull($registro->fresh()->organizacion_id);
    }

    public function test_quita_las_claves_prohibidas_a_cualquier_profundidad(): void
    {
        $registro = app(BitacoraService::class)->registrar(
            AccionBitacora::CompraConfirmada, 'Compra confirmada', datos: [
                'cantidad' => 2,
                'nombre' => 'Ana',
                'Correo' => 'ana@example.com',
                'comprador' => ['telefono' => '0981', 'email' => 'x', 'numeros' => [1, 2]],
                'password' => 'secreto',
                'contraseña' => 'secreto',
                'comprobante' => 'ruta.jpg',
            ],
        );

        $this->assertSame(['cantidad' => 2, 'comprador' => ['numeros' => [1, 2]]], $registro->fresh()->datos);
    }

    public function test_no_se_puede_modificar_un_registro(): void
    {
        $registro = app(BitacoraService::class)->registrar(AccionBitacora::AdhesionCreada, 'Original');

        try {
            $registro->update(['descripcion' => 'Alterada']);
            $this->fail('Debía lanzar LogicException.');
        } catch (LogicException) {
        }

        $this->assertSame('Original', $registro->fresh()->descripcion);
    }

    public function test_no_se_puede_eliminar_un_registro(): void
    {
        $registro = app(BitacoraService::class)->registrar(AccionBitacora::AdhesionCreada, 'Original');

        try {
            $registro->delete();
            $this->fail('Debía lanzar LogicException.');
        } catch (LogicException) {
        }

        $this->assertSame(1, RegistroOperacion::count());
    }

    public static function operacionesMasivas(): array
    {
        return [
            'update masivo de Eloquent' => [fn () => RegistroOperacion::query()->update(['descripcion' => 'Alterada'])],
            'delete masivo de Eloquent' => [fn () => RegistroOperacion::query()->delete()],
            'update con DB::table' => [fn () => DB::table('registro_operaciones')->update(['descripcion' => 'Alterada'])],
            'delete con DB::table' => [fn () => DB::table('registro_operaciones')->delete()],
        ];
    }

    #[DataProvider('operacionesMasivas')]
    public function test_los_triggers_frenan_las_operaciones_que_saltean_el_modelo(callable $operacion): void
    {
        app(BitacoraService::class)->registrar(AccionBitacora::AdhesionCreada, 'Original');

        try {
            $operacion();
            $this->fail('Debía lanzar QueryException.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('solo agregado', $e->getMessage());
        }

        $this->assertSame(['Original'], RegistroOperacion::pluck('descripcion')->all());
    }

    public function test_si_la_transaccion_falla_no_queda_registro(): void
    {
        try {
            DB::transaction(function () {
                app(BitacoraService::class)->registrar(AccionBitacora::AdhesionCreada, 'Adhesión creada');
                throw new RuntimeException('falla');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, RegistroOperacion::count());
    }
}
