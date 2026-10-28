<?php

namespace Tests\Feature;

use App\Enums\AccionBitacora;
use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\RegistroOperacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use App\Services\SolicitudOrganizacionService;
use Database\Seeders\DesarrolloSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CambioPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const PROVISORIA = 'Provisoria1!';

    public function test_aprobar_una_solicitud_marca_al_administrador_para_cambiar_la_contrasena(): void
    {
        Mail::fake();
        $solicitud = SolicitudOrganizacion::factory()->create();

        $resultado = app(SolicitudOrganizacionService::class)->aprobar($solicitud, $this->administradorDePlataforma());

        $this->assertTrue($resultado['administrador']->fresh()->debe_cambiar_password);
    }

    public function test_reenviar_credenciales_vuelve_a_marcar_al_administrador(): void
    {
        Mail::fake();
        $solicitud = SolicitudOrganizacion::factory()->create();
        $administrador = app(SolicitudOrganizacionService::class)->aprobar($solicitud, $this->administradorDePlataforma())['administrador'];
        $administrador->forceFill(['debe_cambiar_password' => false])->save();

        app(SolicitudOrganizacionService::class)->reenviarCredenciales($solicitud);

        $this->assertTrue($administrador->fresh()->debe_cambiar_password);
    }

    public static function rutasBloqueadas(): array
    {
        return [
            'panel' => ['/panel'],
            'adhesiones' => ['/adhesiones'],
            'inicio' => ['/'],
        ];
    }

    #[DataProvider('rutasBloqueadas')]
    public function test_con_la_marca_se_redirige_a_cambiar_la_contrasena(string $ruta): void
    {
        $this->actingAs($this->usuarioMarcado())->get($ruta)->assertRedirect(route('password.cambiar'));
    }

    public function test_con_la_marca_puede_ver_la_pantalla_y_cerrar_sesion(): void
    {
        $usuario = $this->usuarioMarcado();

        $this->actingAs($usuario)->get(route('password.cambiar'))
            ->assertOk()
            ->assertSee('Cambiar contraseña')
            ->assertSee('contraseña provisoria');
        $this->actingAs($usuario)->post(route('logout'))->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_al_iniciar_sesion_con_la_marca_termina_en_cambiar_la_contrasena(): void
    {
        $usuario = $this->usuarioMarcado();

        $this->followingRedirects()
            ->post('/login', ['email' => $usuario->email, 'password' => self::PROVISORIA])
            ->assertSee('Cambiar contraseña');
    }

    public function test_cambiar_la_contrasena_quita_la_marca_y_libera_el_acceso(): void
    {
        $usuario = $this->usuarioMarcado();

        $this->actingAs($usuario)->post(route('password.actualizar'), [
            'password_actual' => self::PROVISORIA,
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ])->assertRedirect(route('panel'))->assertSessionHas('exito', 'Contraseña cambiada.');

        $usuario->refresh();
        $this->assertFalse($usuario->debe_cambiar_password);
        $this->assertTrue(Hash::check('NuevaClave123', $usuario->password));
        $this->actingAs($usuario)->get('/panel')->assertOk();
    }

    public function test_cambiar_la_contrasena_queda_en_la_bitacora_sin_datos_de_la_contrasena(): void
    {
        $usuario = $this->usuarioMarcado();

        $this->actingAs($usuario)->post(route('password.actualizar'), [
            'password_actual' => self::PROVISORIA,
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ]);

        $registro = RegistroOperacion::where('accion', AccionBitacora::PasswordCambiada)->sole();
        $this->assertSame($usuario->id, $registro->user_id);
        $this->assertSame($usuario->organizacion_id, $registro->organizacion_id);
        $this->assertNull($registro->datos);
        $this->assertStringNotContainsString('NuevaClave123', json_encode($registro->getAttributes()));
    }

    public function test_si_los_datos_son_invalidos_no_queda_en_la_bitacora(): void
    {
        $this->actingAs($this->usuarioMarcado())->post(route('password.actualizar'), [
            'password_actual' => 'otra-cosa',
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ]);

        $this->assertSame(0, RegistroOperacion::count());
    }

    public static function datosInvalidos(): array
    {
        return [
            'actual incorrecta' => [['password_actual' => 'otra-cosa'], 'password_actual', 'La contraseña actual no es correcta.'],
            'nueva corta' => [['password' => 'Corta1', 'password_confirmation' => 'Corta1'], 'password', 'La nueva contraseña debe tener al menos 8 caracteres.'],
            'sin confirmar' => [['password_confirmation' => 'Distinta123'], 'password', 'La confirmación no coincide con la nueva contraseña.'],
            'igual a la actual' => [['password' => self::PROVISORIA, 'password_confirmation' => self::PROVISORIA], 'password', 'La nueva contraseña debe ser distinta de la actual.'],
            'sin nueva' => [['password' => '', 'password_confirmation' => ''], 'password', 'Ingresá la nueva contraseña.'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_rechaza_datos_invalidos_y_mantiene_la_marca(array $cambios, string $campo, string $mensaje): void
    {
        $usuario = $this->usuarioMarcado();

        $this->actingAs($usuario)->from(route('password.cambiar'))->post(route('password.actualizar'), array_merge([
            'password_actual' => self::PROVISORIA,
            'password' => 'NuevaClave123',
            'password_confirmation' => 'NuevaClave123',
        ], $cambios))->assertRedirect(route('password.cambiar'))->assertSessionHasErrors([$campo => $mensaje]);

        $usuario->refresh();
        $this->assertTrue($usuario->debe_cambiar_password);
        $this->assertTrue(Hash::check(self::PROVISORIA, $usuario->password));
    }

    public function test_sin_la_marca_no_se_redirige(): void
    {
        $usuario = $this->usuarioMarcado();
        $usuario->forceFill(['debe_cambiar_password' => false])->save();

        $this->actingAs($usuario)->get('/panel')->assertOk();
    }

    public function test_un_invitado_no_entra_a_cambiar_la_contrasena(): void
    {
        $this->get(route('password.cambiar'))->assertRedirect('/login');
        $this->post(route('password.actualizar'))->assertRedirect('/login');
    }

    public function test_los_usuarios_del_seeder_no_tienen_la_marca(): void
    {
        (new DesarrolloSeeder)->run();

        $this->assertGreaterThan(0, User::count());
        $this->assertSame(0, User::where('debe_cambiar_password', true)->count());
    }

    private function usuarioMarcado(): User
    {
        $usuario = User::factory()->create([
            'rol' => Rol::AdministradorOrganizacion,
            'organizacion_id' => Organizacion::factory()->create(['estado' => 'aprobada'])->id,
            'password' => Hash::make(self::PROVISORIA),
        ]);
        $usuario->forceFill(['debe_cambiar_password' => true])->save();

        return $usuario;
    }

    private function administradorDePlataforma(): User
    {
        return User::factory()->create(['rol' => Rol::AdministradorPlataforma, 'organizacion_id' => null]);
    }
}
