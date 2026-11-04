<?php

namespace Tests\Feature;

use App\Enums\EstadoSolicitud;
use App\Enums\Rol;
use App\Mail\CredencialesOrganizacionMail;
use App\Mail\SolicitudRechazadaMail;
use App\Models\Organizacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Revisión de solicitudes por el administrador de plataforma (RF-02, RN-01).
 */
class RevisionSolicitudTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->administrador = User::factory()->create([
            'rol' => Rol::AdministradorPlataforma,
            'organizacion_id' => null,
            'name' => 'Admin Plataforma',
        ]);
    }

    public function test_aprobar_crea_la_organizacion_y_su_administrador_y_envia_credenciales_que_sirven_para_iniciar_sesion(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->administrador)->post(route('plataforma.aprobar', $solicitud))
            ->assertRedirect(route('plataforma.solicitud', $solicitud))
            ->assertSessionHas('exito')
            ->assertSessionMissing('correo_fallido');

        $organizacion = Organizacion::where('nombre', 'Club Deportivo Sur')->sole();
        $this->assertSame('aprobada', $organizacion->estado);

        $usuario = User::where('email', 'ana@example.com')->sole();
        $this->assertSame(Rol::AdministradorOrganizacion, $usuario->rol);
        $this->assertSame($organizacion->id, $usuario->organizacion_id);
        $this->assertSame('Ana Pérez', $usuario->name);

        $solicitud->refresh();
        $this->assertSame(EstadoSolicitud::Aprobada, $solicitud->estado);
        $this->assertSame($this->administrador->id, $solicitud->revisada_por);
        $this->assertNotNull($solicitud->revisada_en);
        $this->assertSame($organizacion->id, $solicitud->organizacion_creada_id);

        $contrasena = $this->contrasenaEnviada();
        $this->assertSame(12, strlen($contrasena));
        $this->assertNotSame($contrasena, $usuario->password);
        $this->assertTrue(Hash::check($contrasena, $usuario->password));
        Mail::assertSent(CredencialesOrganizacionMail::class, fn (CredencialesOrganizacionMail $correo) => $correo->hasTo('ana@example.com')
            && $correo->correo === 'ana@example.com'
            && $correo->organizacion === 'Club Deportivo Sur');

        // Con la contraseña del correo inicia sesión y debe cambiarla antes de seguir.
        $this->post(route('logout'));
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $contrasena])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($usuario);
        $this->get('/panel')->assertRedirect(route('password.cambiar'));
    }

    public function test_rechazar_envia_el_aviso_sin_motivo_y_no_crea_organizacion_ni_usuario(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->administrador)->post(route('plataforma.rechazar', $solicitud))
            ->assertSessionHas('exito', 'Solicitud rechazada.');

        $solicitud->refresh();
        $this->assertSame(EstadoSolicitud::Rechazada, $solicitud->estado);
        $this->assertSame($this->administrador->id, $solicitud->revisada_por);
        $this->assertNull($solicitud->organizacion_creada_id);
        $this->assertSame(0, Organizacion::count());
        $this->assertFalse(User::where('email', 'ana@example.com')->exists());

        Mail::assertNotSent(CredencialesOrganizacionMail::class);
        Mail::assertSent(SolicitudRechazadaMail::class, function (SolicitudRechazadaMail $correo) {
            $html = mb_strtolower($correo->render());

            return $correo->hasTo('ana@example.com')
                && str_contains($html, 'fue rechazada')
                && ! str_contains($html, 'motivo');
        });
    }

    public function test_una_solicitud_revisada_no_aparece_en_pendientes_y_no_se_revisa_de_nuevo(): void
    {
        $aprobada = $this->solicitud();
        $rechazada = $this->solicitud(['organizacion_nombre' => 'Kermés Norte', 'solicitante_correo' => 'beto@example.com']);
        $pendiente = $this->solicitud(['organizacion_nombre' => 'Comisión Vecinal', 'solicitante_correo' => 'caro@example.com']);
        $this->actingAs($this->administrador)->post(route('plataforma.aprobar', $aprobada));
        $this->actingAs($this->administrador)->post(route('plataforma.rechazar', $rechazada));

        $this->actingAs($this->administrador)->get(route('plataforma.solicitudes'))
            ->assertOk()
            ->assertViewHas('pendientes', fn ($pendientes) => $pendientes->modelKeys() === [$pendiente->id])
            ->assertSeeInOrder(['Pendientes', 'Comisión Vecinal', 'Historial'])
            ->assertSee('Admin Plataforma');

        foreach ([$aprobada, $rechazada] as $solicitud) {
            foreach (['plataforma.aprobar', 'plataforma.rechazar'] as $ruta) {
                $this->actingAs($this->administrador)->followingRedirects()->post(route($ruta, $solicitud))
                    ->assertSee('alert-warning', false)
                    ->assertSee('Esta solicitud ya fue revisada.');
            }
        }

        $this->assertSame(EstadoSolicitud::Aprobada, $aprobada->fresh()->estado);
        $this->assertSame(EstadoSolicitud::Rechazada, $rechazada->fresh()->estado);
        $this->assertSame(1, Organizacion::count());
        Mail::assertSent(CredencialesOrganizacionMail::class, 1);
        Mail::assertSent(SolicitudRechazadaMail::class, 1);
    }

    public function test_si_falla_el_correo_al_aprobar_la_aprobacion_se_mantiene_y_se_muestra_la_alerta(): void
    {
        $solicitud = $this->solicitud();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Servidor de correo caído'));

        $this->actingAs($this->administrador)->followingRedirects()->post(route('plataforma.aprobar', $solicitud))
            ->assertOk()
            ->assertSee('alert-danger', false)
            ->assertSee('El correo no se envió')
            ->assertSee('ana@example.com')
            ->assertSee('Reenviar credenciales');

        $this->assertSame(EstadoSolicitud::Aprobada, $solicitud->fresh()->estado);
        $this->assertTrue(Organizacion::where('nombre', 'Club Deportivo Sur')->exists());
        $this->assertTrue(User::where('email', 'ana@example.com')->where('rol', Rol::AdministradorOrganizacion->value)->exists());
    }

    public function test_reenviar_credenciales_cambia_la_contrasena(): void
    {
        $solicitud = $this->solicitud();
        $this->actingAs($this->administrador)->post(route('plataforma.aprobar', $solicitud));
        $anterior = $this->contrasenaEnviada();

        $this->actingAs($this->administrador)->post(route('plataforma.reenviar', $solicitud))
            ->assertSessionHas('exito');

        $nueva = $this->contrasenaEnviada();
        $this->assertNotSame($anterior, $nueva);
        Mail::assertSent(CredencialesOrganizacionMail::class, 2);

        $this->post(route('logout'));
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $anterior])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'ana@example.com', 'password' => $nueva])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_reenviar_credenciales_solo_aparece_y_funciona_en_solicitudes_aprobadas(): void
    {
        $pendiente = $this->solicitud();
        $rechazada = $this->solicitud(['organizacion_nombre' => 'Kermés Norte', 'solicitante_correo' => 'beto@example.com']);
        $this->actingAs($this->administrador)->post(route('plataforma.rechazar', $rechazada));

        foreach ([$pendiente, $rechazada] as $solicitud) {
            $this->actingAs($this->administrador)->get(route('plataforma.solicitud', $solicitud))->assertDontSee('Reenviar credenciales');
            $this->actingAs($this->administrador)->followingRedirects()->post(route('plataforma.reenviar', $solicitud))
                ->assertSee('Solo se pueden reenviar las credenciales de una solicitud aprobada.');
        }

        Mail::assertNotSent(CredencialesOrganizacionMail::class);
    }

    public function test_el_detalle_muestra_todos_los_datos_y_los_botones_de_una_pendiente(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->administrador)->get(route('plataforma.solicitud', $solicitud))
            ->assertOk()
            ->assertSee('Club Deportivo Sur')
            ->assertSee('Ana Pérez')
            ->assertSee('ana@example.com')
            ->assertSee('0981000000')
            ->assertSee('Pendiente')
            ->assertSee('Aprobar')
            ->assertSee('Rechazar');
    }

    public function test_otros_roles_reciben_403_y_un_anonimo_va_al_login(): void
    {
        $solicitud = $this->solicitud();
        $organizacion = Organizacion::factory()->create(['estado' => 'aprobada']);

        foreach ([Rol::Tesorero, Rol::AdministradorOrganizacion, Rol::EncargadoRetiro] as $rol) {
            $usuario = User::factory()->create(['rol' => $rol, 'organizacion_id' => $organizacion->id]);

            $this->actingAs($usuario)->get(route('plataforma.solicitudes'))->assertForbidden();
            $this->actingAs($usuario)->get(route('plataforma.solicitud', $solicitud))->assertForbidden();
            $this->actingAs($usuario)->get(route('plataforma.nota', $solicitud))->assertForbidden();
            $this->actingAs($usuario)->post(route('plataforma.aprobar', $solicitud))->assertForbidden();
            $this->actingAs($usuario)->post(route('plataforma.rechazar', $solicitud))->assertForbidden();
        }

        $this->post(route('logout'));
        $this->get(route('plataforma.solicitudes'))->assertRedirect('/login');
        $this->post(route('plataforma.aprobar', $solicitud))->assertRedirect('/login');

        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->fresh()->estado);
    }

    public function test_el_solicitante_de_una_solicitud_pendiente_no_puede_iniciar_sesion(): void
    {
        $this->post(route('solicitudes.enviar'), [
            'organizacion_nombre' => 'Club Deportivo Sur',
            'solicitante_nombre' => 'Ana Pérez',
            'solicitante_correo' => 'ana@example.com',
            'solicitante_telefono' => '0981000000',
            'nota' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
        ]);

        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'cualquier-cosa'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_administrador_de_plataforma_ve_la_nota_antes_de_aprobar(): void
    {
        Storage::fake('local');
        $ruta = UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf')->store('notas-solicitudes', 'local');
        $solicitud = $this->solicitud(['nota' => $ruta]);

        $this->actingAs($this->administrador)->get(route('plataforma.solicitud', $solicitud))
            ->assertOk()
            ->assertSee('href="'.route('plataforma.nota', $solicitud).'"', false)
            ->assertSee('verificá que la nota esté validada por el ente regulador');

        $this->actingAs($this->administrador)->get(route('plataforma.nota', $solicitud))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_una_solicitud_anterior_sin_nota_lo_indica_y_la_nota_responde_404(): void
    {
        $solicitud = $this->solicitud(['nota' => null]);

        $this->actingAs($this->administrador)->get(route('plataforma.solicitud', $solicitud))
            ->assertSee('Sin nota (solicitud anterior a este requisito)');
        $this->actingAs($this->administrador)->get(route('plataforma.nota', $solicitud))->assertNotFound();
    }

    private function solicitud(array $atributos = []): SolicitudOrganizacion
    {
        return SolicitudOrganizacion::factory()->create([
            'organizacion_nombre' => 'Club Deportivo Sur',
            'solicitante_nombre' => 'Ana Pérez',
            'solicitante_correo' => 'ana@example.com',
            'solicitante_telefono' => '0981000000',
            ...$atributos,
        ]);
    }

    /**
     * Contraseña del último correo de credenciales enviado.
     */
    private function contrasenaEnviada(): string
    {
        return Mail::sent(CredencialesOrganizacionMail::class)->last()->contrasena;
    }
}
