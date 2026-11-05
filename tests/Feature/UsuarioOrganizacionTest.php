<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\CredencialesUsuarioMail;
use App\Models\Adhesion;
use App\Models\Organizacion;
use App\Models\User;
use App\Services\UsuarioOrganizacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Gestión de usuarios de la organización por su administrador (RN-05).
 */
class UsuarioOrganizacionTest extends TestCase
{
    use RefreshDatabase;

    private Organizacion $organizacion;

    private Organizacion $otraOrganizacion;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->organizacion = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Organización A']);
        $this->otraOrganizacion = Organizacion::factory()->create(['estado' => 'aprobada', 'nombre' => 'Organización B']);
        $this->administrador = User::factory()->create([
            'rol' => Rol::AdministradorOrganizacion,
            'organizacion_id' => $this->organizacion->id,
        ]);
    }

    public function test_el_administrador_crea_un_tesorero_que_recibe_credenciales_y_puede_iniciar_sesion(): void
    {
        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos())
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('exito')
            ->assertSessionMissing('correo_fallido');

        $usuario = User::where('email', 'ana@example.com')->sole();
        $this->assertSame(Rol::Tesorero, $usuario->rol);
        $this->assertSame($this->organizacion->id, $usuario->organizacion_id);
        $this->assertSame('Ana Pérez', $usuario->name);
        $this->assertTrue($usuario->activo);
        $this->assertTrue($usuario->debe_cambiar_password);

        $contrasena = $this->contrasenaEnviada();
        $this->assertSame(12, strlen($contrasena));
        $this->assertNotSame($contrasena, $usuario->password);
        $this->assertTrue(Hash::check($contrasena, $usuario->password));
        Mail::assertSent(CredencialesUsuarioMail::class, fn (CredencialesUsuarioMail $correo) => $correo->hasTo('ana@example.com')
            && $correo->correo === 'ana@example.com'
            && $correo->rol === Rol::Tesorero
            && $correo->organizacion === 'Organización A');

        $this->post(route('logout'));
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $contrasena])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($usuario);
        $this->get('/panel')->assertRedirect(route('password.cambiar'));
    }

    public function test_la_organizacion_del_formulario_se_ignora_y_se_usa_la_del_administrador(): void
    {
        $this->actingAs($this->administrador)
            ->post(route('usuarios.guardar'), $this->datos(['organizacion_id' => $this->otraOrganizacion->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($this->organizacion->id, User::where('email', 'ana@example.com')->sole()->organizacion_id);
    }

    public static function rolesRechazados(): array
    {
        return [
            'administrador de organización' => [Rol::AdministradorOrganizacion->value],
            'administrador de plataforma' => [Rol::AdministradorPlataforma->value],
            'valor inventado' => ['superusuario'],
        ];
    }

    #[DataProvider('rolesRechazados')]
    public function test_un_rol_no_permitido_es_rechazado(string $rol): void
    {
        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos(['rol' => $rol]))
            ->assertSessionHasErrors(['rol' => 'Solo se pueden crear usuarios con rol Tesorero o Encargado de retiro.']);

        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
        Mail::assertNothingSent();
    }

    public function test_un_correo_ya_registrado_en_cualquier_organizacion_es_rechazado(): void
    {
        $this->usuario(Rol::Tesorero, $this->otraOrganizacion, ['email' => 'ana@example.com']);

        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos(['email' => 'ANA@Example.com']))
            ->assertSessionHasErrors(['email' => 'Ese correo ya está registrado en la plataforma.']);

        $this->assertSame(1, User::where('email', 'ana@example.com')->count());
        Mail::assertNothingSent();
    }

    public function test_un_correo_con_formato_invalido_es_rechazado(): void
    {
        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos(['email' => 'ana-arroba-example']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
    }

    public function test_la_lista_solo_muestra_tesoreros_y_encargados_de_la_organizacion_propia(): void
    {
        $this->usuario(Rol::Tesorero, $this->organizacion, ['name' => 'Tesorero Propio']);
        $this->usuario(Rol::EncargadoRetiro, $this->organizacion, ['name' => 'Encargado Propio', 'activo' => false]);
        $this->usuario(Rol::Tesorero, $this->otraOrganizacion, ['name' => 'Tesorero Ajeno']);
        $this->usuario(Rol::EncargadoRetiro, $this->otraOrganizacion, ['name' => 'Encargado Ajeno']);

        $this->actingAs($this->administrador)->get(route('usuarios.index'))
            ->assertOk()
            ->assertSeeInOrder(['Encargado Propio', 'Encargado de retiro', 'Inactivo', 'Tesorero Propio', 'Tesorero', 'Activo'])
            ->assertDontSee('Tesorero Ajeno')
            ->assertDontSee('Encargado Ajeno')
            ->assertViewHas('usuarios', fn ($usuarios) => $usuarios->every(fn (User $u) => $u->organizacion_id === $this->organizacion->id)
                && $usuarios->count() === 2);
    }

    public function test_las_acciones_sobre_un_usuario_de_otra_organizacion_responden_404_y_no_cambian_nada(): void
    {
        $ajeno = $this->usuario(Rol::Tesorero, $this->otraOrganizacion);
        $inactivo = $this->usuario(Rol::Tesorero, $this->otraOrganizacion, ['activo' => false]);
        $password = $ajeno->password;

        foreach (['usuarios.desactivar', 'usuarios.reenviar'] as $ruta) {
            $this->actingAs($this->administrador)->post(route($ruta, $ajeno))->assertNotFound();
        }
        $this->actingAs($this->administrador)->post(route('usuarios.reactivar', $inactivo))->assertNotFound();
        $this->actingAs($this->administrador)->post(route('usuarios.desactivar', 999999))->assertNotFound();

        $this->assertTrue($ajeno->fresh()->activo);
        $this->assertSame($password, $ajeno->fresh()->password);
        $this->assertFalse($inactivo->fresh()->activo);
        Mail::assertNothingSent();
    }

    public function test_un_usuario_desactivado_no_inicia_sesion_pierde_la_abierta_y_al_reactivarlo_vuelve_a_entrar(): void
    {
        $usuario = $this->usuario(Rol::Tesorero, $this->organizacion, ['email' => 'teso@example.com', 'password' => 'secreto123']);
        $servicio = app(UsuarioOrganizacionService::class);

        // Con la sesión abierta, la pierde en la siguiente petición.
        $this->post('/login', ['email' => 'teso@example.com', 'password' => 'secreto123']);
        $this->get('/panel')->assertOk();
        $servicio->desactivar($this->administrador, $usuario);
        // Como en una petición nueva real: el guard relee de la base el usuario de la sesión.
        Auth::forgetGuards();

        $this->get('/panel')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Tu usuario está desactivado. Comunicate con el administrador de tu organización.']);
        $this->assertGuest();

        // Desactivado, no puede iniciar sesión.
        $this->post('/login', ['email' => 'teso@example.com', 'password' => 'secreto123'])
            ->assertSessionHasErrors(['email' => 'Tu usuario está desactivado. Comunicate con el administrador de tu organización.']);
        $this->assertGuest();

        $servicio->reactivar($this->administrador, $usuario);
        $this->post('/login', ['email' => 'teso@example.com', 'password' => 'secreto123'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($usuario);
        $this->get('/panel')->assertOk();
    }

    public function test_desactivar_y_reactivar_desde_la_lista(): void
    {
        $usuario = $this->usuario(Rol::EncargadoRetiro, $this->organizacion, ['name' => 'Beto']);

        $this->actingAs($this->administrador)->post(route('usuarios.desactivar', $usuario))
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('exito', 'Se desactivó a Beto.');
        $this->assertFalse($usuario->fresh()->activo);
        $this->actingAs($this->administrador)->get(route('usuarios.index'))->assertSee('Reactivar');

        $this->actingAs($this->administrador)->post(route('usuarios.reactivar', $usuario))
            ->assertSessionHas('exito', 'Se reactivó a Beto.');
        $this->assertTrue($usuario->fresh()->activo);
    }

    public function test_no_se_puede_desactivar_al_propio_administrador_ni_a_otro_administrador_de_la_organizacion(): void
    {
        $otroAdministrador = $this->usuario(Rol::AdministradorOrganizacion, $this->organizacion);

        $this->actingAs($this->administrador)->followingRedirects()->post(route('usuarios.desactivar', $this->administrador))
            ->assertSee('alert-warning', false)
            ->assertSee('No podés gestionar tu propio usuario.');
        $this->actingAs($this->administrador)->followingRedirects()->post(route('usuarios.desactivar', $otroAdministrador))
            ->assertSee('Solo se pueden gestionar usuarios con rol Tesorero o Encargado de retiro.');
        $this->actingAs($this->administrador)->followingRedirects()->post(route('usuarios.reenviar', $otroAdministrador))
            ->assertSee('Solo se pueden gestionar usuarios con rol Tesorero o Encargado de retiro.');

        $this->assertTrue($this->administrador->fresh()->activo);
        $this->assertTrue($otroAdministrador->fresh()->activo);
        Mail::assertNothingSent();
    }

    public function test_reenviar_credenciales_cambia_la_contrasena(): void
    {
        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos());
        $usuario = User::where('email', 'ana@example.com')->sole();
        $usuario->forceFill(['debe_cambiar_password' => false])->save();
        $anterior = $this->contrasenaEnviada();

        $this->actingAs($this->administrador)->post(route('usuarios.reenviar', $usuario))->assertSessionHas('exito');

        $nueva = $this->contrasenaEnviada();
        $this->assertNotSame($anterior, $nueva);
        $this->assertTrue($usuario->fresh()->debe_cambiar_password);
        Mail::assertSent(CredencialesUsuarioMail::class, 2);

        $this->post(route('logout'));
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $anterior])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $nueva])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_si_falla_el_correo_al_crear_el_usuario_queda_creado_y_se_muestra_la_alerta(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Servidor de correo caído'));

        $this->actingAs($this->administrador)->followingRedirects()->post(route('usuarios.guardar'), $this->datos())
            ->assertOk()
            ->assertSee('alert-danger', false)
            ->assertSee('El correo no se envió')
            ->assertSee('ana@example.com')
            ->assertSee('Reenviar credenciales');

        $usuario = User::where('email', 'ana@example.com')->sole();
        $this->assertSame($this->organizacion->id, $usuario->organizacion_id);
        $this->assertTrue($usuario->debe_cambiar_password);
    }

    public function test_otros_roles_reciben_403_y_un_anonimo_va_al_login(): void
    {
        $tesorero = $this->usuario(Rol::Tesorero, $this->organizacion);

        foreach ([Rol::Tesorero, Rol::EncargadoRetiro, Rol::AdministradorPlataforma] as $rol) {
            $usuario = $rol === Rol::AdministradorPlataforma
                ? User::factory()->create(['rol' => $rol, 'organizacion_id' => null])
                : $this->usuario($rol, $this->organizacion);

            $this->actingAs($usuario)->get(route('usuarios.index'))->assertForbidden();
            $this->actingAs($usuario)->get(route('usuarios.crear'))->assertForbidden();
            $this->actingAs($usuario)->post(route('usuarios.guardar'), $this->datos())->assertForbidden();
            $this->actingAs($usuario)->post(route('usuarios.desactivar', $tesorero))->assertForbidden();
            $this->actingAs($usuario)->get('/panel')->assertDontSee('class="nav-link" href="'.route('usuarios.index').'"', false);
        }

        $this->post(route('logout'));
        $this->get(route('usuarios.index'))->assertRedirect('/login');
        $this->post(route('usuarios.desactivar', $tesorero))->assertRedirect('/login');

        $this->assertTrue($tesorero->fresh()->activo);
        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
    }

    public function test_el_enlace_usuarios_aparece_para_el_administrador_de_organizacion(): void
    {
        $this->actingAs($this->administrador)->get('/panel')->assertSee(route('usuarios.index'));
        $this->actingAs($this->administrador)->get(route('usuarios.crear'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('value="tesorero"', false)
            ->assertSee('value="encargado_retiro"', false)
            ->assertDontSee('value="administrador_organizacion"', false);
    }

    public function test_un_tesorero_creado_por_el_administrador_solo_ve_las_adhesiones_de_su_organizacion(): void
    {
        Adhesion::factory()->vigente()->create(['organizacion_id' => $this->organizacion->id, 'motivo' => 'Viaje de estudios']);
        Adhesion::factory()->vigente()->create(['organizacion_id' => $this->otraOrganizacion->id, 'motivo' => 'Kermés ajena']);

        $this->actingAs($this->administrador)->post(route('usuarios.guardar'), $this->datos());
        $contrasena = $this->contrasenaEnviada();
        $this->post(route('logout'));

        $this->post('/login', ['email' => 'ana@example.com', 'password' => $contrasena]);
        $this->post(route('password.actualizar'), [
            'password_actual' => $contrasena,
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertSessionHasNoErrors();

        $this->get(route('tesoreria.index'))
            ->assertOk()
            ->assertSee('Viaje de estudios')
            ->assertDontSee('Kermés ajena');
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'rol' => Rol::Tesorero->value,
        ], $cambios);
    }

    private function usuario(Rol $rol, Organizacion $organizacion, array $atributos = []): User
    {
        return User::factory()->create(['rol' => $rol, 'organizacion_id' => $organizacion->id, ...$atributos]);
    }

    /**
     * Contraseña del último correo de credenciales enviado.
     */
    private function contrasenaEnviada(): string
    {
        return Mail::sent(CredencialesUsuarioMail::class)->last()->contrasena;
    }
}
