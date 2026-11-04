<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\Rol;
use App\Exceptions\AdhesionBloqueadaException;
use App\Exceptions\CompraRetiradaException;
use App\Models\Organizacion;
use App\Models\RegistroOperacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use App\Services\AdhesionService;
use App\Services\CambioPasswordService;
use App\Services\CompraService;
use App\Services\SolicitudOrganizacionService;
use App\Services\UnidadExtraordinariaService;
use App\Services\UsuarioOrganizacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    // 1 · Cada operación crea exactamente una fila con los datos correctos.

    public function test_crear_actualizar_y_eliminar_una_adhesion(): void
    {
        $admin = $this->usuario(Rol::AdministradorOrganizacion);
        $this->actingAs($admin);

        $adhesion = $this->adhesion($this->organizacion->id);
        app(AdhesionService::class)->actualizar($adhesion, ['cantidad_unidades' => 12]);
        app(AdhesionService::class)->eliminar($adhesion);

        $this->assertRegistro(AccionBitacora::AdhesionCreada, $this->organizacion->id, $adhesion->id, $admin);
        $this->assertRegistro(AccionBitacora::AdhesionActualizada, $this->organizacion->id, $adhesion->id, $admin);
        $this->assertRegistro(AccionBitacora::AdhesionEliminada, $this->organizacion->id, $adhesion->id, $admin);
        $this->assertSame(3, RegistroOperacion::count());
    }

    public function test_compra_confirmada_anulada_y_retiro(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $anulada = $this->comprar($adhesion, [1]);
        $retirada = $this->comprar($adhesion, [2]);

        $tesorero = $this->usuario(Rol::Tesorero);
        $this->actingAs($tesorero);
        $this->anular($anulada);

        $encargado = $this->usuario(Rol::EncargadoRetiro);
        $this->actingAs($encargado);
        $this->retirar($retirada);

        $this->assertSame(2, RegistroOperacion::where('accion', AccionBitacora::CompraConfirmada)->count());
        $this->assertRegistro(AccionBitacora::CompraAnulada, $this->organizacion->id, $adhesion->id, $tesorero);
        $this->assertRegistro(AccionBitacora::RetiroConfirmado, $this->organizacion->id, $adhesion->id, $encargado);
    }

    public function test_unidad_extraordinaria(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $tesorero = $this->usuario(Rol::Tesorero);
        $this->actingAs($tesorero);

        app(UnidadExtraordinariaService::class)->registrar($adhesion);

        $registro = $this->assertRegistro(AccionBitacora::UnidadExtraordinariaRegistrada, $this->organizacion->id, $adhesion->id, $tesorero);
        $this->assertSame(['numero' => 11], $registro->datos);
    }

    public function test_solicitud_creada_aprobada_rechazada_y_reenvio_de_credenciales(): void
    {
        $servicio = app(SolicitudOrganizacionService::class);
        $solicitud = $servicio->solicitar(SolicitudOrganizacion::factory()->raw(), UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'));
        $this->assertRegistro(AccionBitacora::SolicitudCreada, null, null, null);

        $plataforma = User::factory()->create(['rol' => Rol::AdministradorPlataforma]);
        $this->actingAs($plataforma);
        $organizacion = $servicio->aprobar($solicitud, $plataforma)['organizacion'];
        $servicio->reenviarCredenciales($solicitud);
        $servicio->rechazar(SolicitudOrganizacion::factory()->create(), $plataforma);

        $this->assertRegistro(AccionBitacora::SolicitudAprobada, null, null, $plataforma);
        $this->assertRegistro(AccionBitacora::SolicitudRechazada, null, null, $plataforma);
        $this->assertRegistro(AccionBitacora::CredencialesReenviadas, $organizacion->id, null, $plataforma);
        $this->assertSame(4, RegistroOperacion::count());
    }

    public function test_usuario_creado_desactivado_reactivado_y_reenvio_de_credenciales(): void
    {
        $admin = $this->usuario(Rol::AdministradorOrganizacion);
        $this->actingAs($admin);
        $servicio = app(UsuarioOrganizacionService::class);

        $usuario = $servicio->crear($admin, ['name' => 'Luis Gómez', 'email' => 'luis@example.com', 'rol' => Rol::Tesorero])['usuario'];
        $servicio->desactivar($admin, $usuario);
        $servicio->reactivar($admin, $usuario);
        $servicio->reenviarCredenciales($admin, $usuario);

        foreach ([AccionBitacora::UsuarioCreado, AccionBitacora::UsuarioDesactivado, AccionBitacora::UsuarioReactivado, AccionBitacora::CredencialesReenviadas] as $accion) {
            $registro = $this->assertRegistro($accion, $this->organizacion->id, null, $admin);
            $this->assertSame(['user_id' => $usuario->id, 'rol' => 'tesorero'], $registro->datos);
        }
        $this->assertSame(4, RegistroOperacion::count());
    }

    public function test_contrasena_cambiada(): void
    {
        $usuario = $this->usuario(Rol::Tesorero);
        $this->actingAs($usuario);

        app(CambioPasswordService::class)->cambiar($usuario, 'NuevaClave123');

        $registro = $this->assertRegistro(AccionBitacora::PasswordCambiada, $this->organizacion->id, null, $usuario);
        $this->assertNull($registro->datos);
    }

    // 2 · La compra pública no depende de quién tenga sesión iniciada.

    public function test_la_compra_sin_sesion_queda_sin_usuario_y_con_la_organizacion_de_la_adhesion(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);

        $this->comprar($adhesion, [1]);

        $this->assertRegistro(AccionBitacora::CompraConfirmada, $this->organizacion->id, $adhesion->id, null);
    }

    public function test_con_un_usuario_de_otra_organizacion_logueado_la_compra_queda_en_la_organizacion_de_la_adhesion(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $ajeno = User::factory()->create([
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'rol' => Rol::Tesorero,
        ]);

        $this->actingAs($ajeno)->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1]])->assertSessionHasNoErrors();
        $this->actingAs($ajeno)->post(route('publico.confirmar', $adhesion->codigo_publico), [
            'nombre' => 'Ana Pérez',
            'telefono' => '0981000000',
            'correo' => 'ana@example.com',
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        $registro = RegistroOperacion::withoutGlobalScopes()->where('accion', AccionBitacora::CompraConfirmada)->sole();
        $this->assertSame($this->organizacion->id, $registro->organizacion_id);
        $this->assertSame($adhesion->id, $registro->adhesion_id);
    }

    // 3 · Una operación que falla no deja registro.

    public function test_anular_una_compra_retirada_no_deja_registro(): void
    {
        $compra = $this->comprar($this->adhesion($this->organizacion->id), [1]);
        $this->actingAs($this->usuario(Rol::EncargadoRetiro));
        $this->retirar($compra);
        $this->actingAs($this->usuario(Rol::Tesorero));
        $antes = RegistroOperacion::count();

        try {
            app(CompraService::class)->anular($compra, 'Comprobante falso');
            $this->fail('Debía lanzar CompraRetiradaException.');
        } catch (CompraRetiradaException) {
        }

        $this->assertSame($antes, RegistroOperacion::count());
        $this->assertSame(0, RegistroOperacion::where('accion', AccionBitacora::CompraAnulada)->count());
    }

    public function test_eliminar_una_adhesion_bloqueada_no_deja_registro(): void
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

    // 5 · Sin datos personales ni secretos.

    public function test_los_registros_de_compras_no_contienen_datos_del_comprador(): void
    {
        $adhesion = $this->adhesion($this->organizacion->id);
        $compra = $this->comprar($adhesion, [3, 1]);
        $this->actingAs($this->usuario(Rol::Tesorero));
        $this->anular($compra);

        $registros = RegistroOperacion::whereIn('accion', [AccionBitacora::CompraConfirmada, AccionBitacora::CompraAnulada])->get();
        $this->assertCount(2, $registros);
        $this->assertSame(['compra_id' => $compra->id, 'cantidad_unidades' => 2, 'numeros' => [1, 3]], $registros[0]->datos);
        $this->assertSinTextos($registros, ['Ana', '0981000000', 'ana@example.com', basename($compra->comprobante)]);
    }

    public function test_los_registros_de_usuarios_y_solicitudes_no_contienen_nombre_correo_ni_contrasenas(): void
    {
        $admin = $this->usuario(Rol::AdministradorOrganizacion);
        $this->actingAs($admin);
        $usuario = app(UsuarioOrganizacionService::class)
            ->crear($admin, ['name' => 'Luis Gómez', 'email' => 'luis@example.com', 'rol' => Rol::Tesorero])['usuario'];
        app(UsuarioOrganizacionService::class)->reenviarCredenciales($admin, $usuario);

        $solicitud = app(SolicitudOrganizacionService::class)->solicitar(SolicitudOrganizacion::factory()->raw(), UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'));
        $plataforma = User::factory()->create(['rol' => Rol::AdministradorPlataforma]);
        $this->actingAs($plataforma);
        $administrador = app(SolicitudOrganizacionService::class)->aprobar($solicitud, $plataforma)['administrador'];

        $this->assertSinTextos(RegistroOperacion::all(), [
            'Luis', 'luis@example.com', $usuario->fresh()->password,
            $solicitud->solicitante_nombre, $solicitud->solicitante_correo, $solicitud->solicitante_telefono,
            $administrador->fresh()->password, 'password', 'contrase',
        ]);
    }

    // 6 · Cambios de una adhesión.

    public function test_actualizar_una_adhesion_guarda_antes_y_despues(): void
    {
        $this->actingAs($this->usuario(Rol::AdministradorOrganizacion));
        $adhesion = $this->adhesion($this->organizacion->id, ['motivo' => 'Kermés', 'precio_unitario' => 5000]);

        app(AdhesionService::class)->actualizar($adhesion, ['motivo' => 'Kermés 2026', 'precio_unitario' => 7000, 'cantidad_unidades' => 10]);

        $registro = RegistroOperacion::where('accion', AccionBitacora::AdhesionActualizada)->sole();
        $this->assertSame(['motivo' => ['Kermés', 'Kermés 2026'], 'precio_unitario' => [5000, 7000]], $registro->datos);
    }

    // 8 · Lo que no se registra.

    public function test_los_inicios_de_sesion_y_las_reservas_no_generan_registros(): void
    {
        $usuario = $this->usuario(Rol::Tesorero);
        $adhesion = $this->adhesion($this->organizacion->id);
        $antes = RegistroOperacion::count();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($usuario);
        auth()->logout();
        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => [1, 2]])->assertSessionHasNoErrors();
        $this->get(route('publico.avance', $adhesion->codigo_publico))->assertOk();

        $this->assertSame($antes, RegistroOperacion::count());
    }

    private function assertRegistro(AccionBitacora $accion, ?int $organizacionId, ?int $adhesionId, ?User $usuario): RegistroOperacion
    {
        // sole() falla si no hay exactamente una fila con esa acción.
        $registro = RegistroOperacion::withoutGlobalScopes()->where('accion', $accion)->sole();

        $this->assertSame($organizacionId, $registro->organizacion_id, "organizacion_id de {$accion->value}");
        $this->assertSame($adhesionId, $registro->adhesion_id, "adhesion_id de {$accion->value}");
        $this->assertSame($usuario?->id, $registro->user_id, "user_id de {$accion->value}");

        return $registro;
    }

    private function assertSinTextos($registros, array $textos): void
    {
        $json = json_encode($registros->map->getAttributes(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ($textos as $texto) {
            $this->assertStringNotContainsStringIgnoringCase($texto, $json);
        }
    }

    private function usuario(Rol $rol): User
    {
        return User::factory()->create(['organizacion_id' => $this->organizacion->id, 'rol' => $rol]);
    }
}
