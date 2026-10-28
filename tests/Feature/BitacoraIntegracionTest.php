<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\Rol;
use App\Exceptions\AdhesionBloqueadaException;
use App\Models\Organizacion;
use App\Models\RegistroOperacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use App\Services\AdhesionService;
use App\Services\SolicitudOrganizacionService;
use App\Services\UnidadExtraordinariaService;
use App\Services\UsuarioOrganizacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\ComprasDePrueba;
use Tests\TestCase;

class BitacoraIntegracionTest extends TestCase
{
    use ComprasDePrueba;
    use RefreshDatabase;

    private Organizacion $organizacion;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);
    }

    public function test_registra_crear_actualizar_y_eliminar_una_adhesion(): void
    {
        $admin = $this->usuario(Rol::AdministradorOrganizacion);
        $this->actingAs($admin);

        $adhesion = $this->adhesion($this->organizacion->id);
        app(AdhesionService::class)->actualizar($adhesion, ['cantidad_unidades' => 12]);
        app(AdhesionService::class)->eliminar($adhesion);

        $registros = RegistroOperacion::orderBy('id')->get();
        $this->assertSame(
            [AccionBitacora::AdhesionCreada, AccionBitacora::AdhesionActualizada, AccionBitacora::AdhesionEliminada],
            $registros->pluck('accion')->all(),
        );
        $this->assertSame(['cantidad_unidades' => [10, 12]], $registros[1]->datos);

        foreach ($registros as $registro) {
            $this->assertSame($this->organizacion->id, $registro->organizacion_id);
            $this->assertSame($adhesion->id, $registro->adhesion_id);
            $this->assertSame($admin->id, $registro->user_id);
        }
    }

    public function test_una_operacion_rechazada_no_deja_registro(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->comprar($adhesion, [1]);
        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion));
        $antes = RegistroOperacion::count();

        try {
            app(AdhesionService::class)->eliminar($adhesion);
            $this->fail('Debía lanzar AdhesionBloqueadaException.');
        } catch (AdhesionBloqueadaException) {
        }

        $this->assertSame($antes, RegistroOperacion::count());
    }

    public function test_registra_la_compra_sin_datos_del_comprador_y_luego_el_retiro(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $compra = $this->comprar($adhesion, [3, 1]);

        $confirmada = RegistroOperacion::where('accion', AccionBitacora::CompraConfirmada)->sole();
        $this->assertNull($confirmada->user_id);
        $this->assertSame($adhesion->id, $confirmada->adhesion_id);
        $this->assertSame(['compra_id' => $compra->id, 'cantidad_unidades' => 2, 'numeros' => [1, 3]], $confirmada->datos);
        $this->assertStringNotContainsString('Ana', json_encode($confirmada->getAttributes()));

        $this->actingAs($this->usuario(Rol::EncargadoRetiro));
        $this->retirar($compra);

        $retiro = RegistroOperacion::where('accion', AccionBitacora::RetiroConfirmado)->sole();
        $this->assertSame(['compra_id' => $compra->id, 'cantidad_unidades' => 2], $retiro->datos);
    }

    public function test_registra_la_anulacion_con_su_motivo(): void
    {
        $compra = $this->comprar($this->adhesion($this->organizacion->id), [1]);
        $this->actingAs($this->usuario(Rol::Tesorero));

        $this->anular($compra);

        $registro = RegistroOperacion::where('accion', AccionBitacora::CompraAnulada)->sole();
        $this->assertSame(['compra_id' => $compra->id, 'motivo' => 'Comprobante falso'], $registro->datos);
        $this->assertSame("Compra #{$compra->id} anulada por el tesorero", $registro->descripcion);
    }

    public function test_registra_la_unidad_extraordinaria_con_su_numero(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $this->actingAs($this->usuario(Rol::Tesorero));

        app(UnidadExtraordinariaService::class)->registrar($adhesion);

        $registro = RegistroOperacion::where('accion', AccionBitacora::UnidadExtraordinariaRegistrada)->sole();
        $this->assertSame(['numero' => 11], $registro->datos);
    }

    public function test_los_eventos_de_solicitud_no_guardan_datos_del_solicitante(): void
    {
        $servicio = app(SolicitudOrganizacionService::class);
        $solicitud = $servicio->solicitar(SolicitudOrganizacion::factory()->raw());
        $plataforma = User::factory()->create(['rol' => Rol::AdministradorPlataforma]);
        $this->actingAs($plataforma);

        $resultado = $servicio->aprobar($solicitud, $plataforma);
        $servicio->reenviarCredenciales($solicitud);
        $servicio->rechazar(SolicitudOrganizacion::factory()->create(), $plataforma);

        $registros = RegistroOperacion::orderBy('id')->get();
        $this->assertSame(
            [AccionBitacora::SolicitudCreada, AccionBitacora::SolicitudAprobada, AccionBitacora::CredencialesReenviadas, AccionBitacora::SolicitudRechazada],
            $registros->pluck('accion')->all(),
        );
        $this->assertSame([null, null, $resultado['organizacion']->id, null], $registros->pluck('organizacion_id')->all());
        $this->assertSame(['solicitud_id' => $solicitud->id], $registros[0]->datos);
        $this->assertStringNotContainsString($solicitud->solicitante_correo, $registros->toJson());
        $this->assertStringNotContainsString($solicitud->solicitante_nombre, $registros->toJson());
    }

    public function test_registra_la_gestion_de_usuarios_con_user_id_y_rol(): void
    {
        $admin = $this->usuario(Rol::AdministradorOrganizacion);
        $servicio = app(UsuarioOrganizacionService::class);

        $usuario = $servicio->crear($admin, ['name' => 'Luis', 'email' => 'luis@example.com', 'rol' => Rol::Tesorero])['usuario'];
        $servicio->desactivar($admin, $usuario);
        $servicio->reactivar($admin, $usuario);
        $servicio->reenviarCredenciales($admin, $usuario);

        $registros = RegistroOperacion::orderBy('id')->get();
        $this->assertSame(
            [AccionBitacora::UsuarioCreado, AccionBitacora::UsuarioDesactivado, AccionBitacora::UsuarioReactivado, AccionBitacora::CredencialesReenviadas],
            $registros->pluck('accion')->all(),
        );

        foreach ($registros as $registro) {
            $this->assertSame($this->organizacion->id, $registro->organizacion_id);
            $this->assertSame(['user_id' => $usuario->id, 'rol' => 'tesorero'], $registro->datos);
        }
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create(['organizacion_id' => $this->organizacion->id, 'rol' => $rol]);
    }
}
