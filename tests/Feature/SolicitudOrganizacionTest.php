<?php

namespace Tests\Feature;

use App\Enums\EstadoSolicitud;
use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\SolicitudOrganizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Formulario público de solicitud de organización (RF-01, RN-08).
 */
class SolicitudOrganizacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
    }

    public function test_una_solicitud_valida_queda_pendiente_y_muestra_la_confirmacion(): void
    {
        $this->post(route('solicitudes.enviar'), $this->datos())
            ->assertRedirect(route('solicitudes.enviada'));

        $solicitud = SolicitudOrganizacion::sole();
        $this->assertSame(EstadoSolicitud::Pendiente, $solicitud->estado);
        $this->assertSame('Club Deportivo Sur', $solicitud->organizacion_nombre);
        $this->assertSame('ana@example.com', $solicitud->solicitante_correo);
        $this->assertNull($solicitud->revisada_por);
        $this->assertNull($solicitud->organizacion_creada_id);
        Storage::disk('local')->assertExists($solicitud->nota);

        $this->get(route('solicitudes.enviada'))
            ->assertOk()
            ->assertSee('Solicitud enviada')
            ->assertSee('pendiente de revisión')
            ->assertSee('24 horas');
    }

    public static function datosInvalidos(): array
    {
        return [
            'sin organización' => [['organizacion_nombre' => ''], 'organizacion_nombre'],
            'sin nombre' => [['solicitante_nombre' => ''], 'solicitante_nombre'],
            'sin correo' => [['solicitante_correo' => ''], 'solicitante_correo'],
            'sin teléfono' => [['solicitante_telefono' => ''], 'solicitante_telefono'],
            'correo inválido' => [['solicitante_correo' => 'ana-arroba-example'], 'solicitante_correo'],
            'sin nota' => [['nota' => null], 'nota'],
            'nota con formato no permitido' => [['nota' => fn () => UploadedFile::fake()->create('nota.docx', 100)], 'nota'],
            'nota de más de 5 MB' => [['nota' => fn () => UploadedFile::fake()->create('nota.pdf', 5121, 'application/pdf')], 'nota'],
        ];
    }

    #[DataProvider('datosInvalidos')]
    public function test_faltando_un_dato_o_con_correo_invalido_es_rechazada(array $cambios, string $campo): void
    {
        // Los archivos falsos se crean acá: el proveedor de datos corre antes que la aplicación.
        $cambios = array_map(fn ($valor) => $valor instanceof \Closure ? $valor() : $valor, $cambios);

        $this->post(route('solicitudes.enviar'), $this->datos($cambios))->assertSessionHasErrors($campo);

        $this->assertSame(0, SolicitudOrganizacion::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_una_segunda_solicitud_pendiente_con_el_mismo_correo_es_rechazada(): void
    {
        $this->post(route('solicitudes.enviar'), $this->datos());

        $this->from(route('solicitudes.formulario'))
            ->post(route('solicitudes.enviar'), $this->datos(['organizacion_nombre' => 'Otra organización', 'solicitante_correo' => 'ANA@Example.com']))
            ->assertRedirect(route('solicitudes.formulario'))
            ->assertSessionHasErrors(['solicitante_correo' => 'Ya hay una solicitud pendiente con ese correo.']);

        $this->assertSame(1, SolicitudOrganizacion::count());
    }

    public function test_una_segunda_solicitud_pendiente_con_el_mismo_nombre_sin_distinguir_mayusculas_es_rechazada(): void
    {
        $this->post(route('solicitudes.enviar'), $this->datos());

        $this->followingRedirects()
            ->from(route('solicitudes.formulario'))
            ->post(route('solicitudes.enviar'), $this->datos(['organizacion_nombre' => '  club deportivo   SUR ', 'solicitante_correo' => 'beto@example.com', 'solicitante_nombre' => 'Beto']))
            ->assertSee('Ya hay una solicitud pendiente para una organización con ese nombre.')
            ->assertDontSee('ana@example.com')
            ->assertDontSee('Ana Pérez');

        $this->assertSame(1, SolicitudOrganizacion::count());
    }

    public function test_tras_ser_rechazada_se_puede_enviar_una_nueva_con_los_mismos_datos(): void
    {
        $this->post(route('solicitudes.enviar'), $this->datos());
        SolicitudOrganizacion::sole()->forceFill(['estado' => EstadoSolicitud::Rechazada])->save();

        $this->post(route('solicitudes.enviar'), $this->datos())
            ->assertRedirect(route('solicitudes.enviada'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, SolicitudOrganizacion::where('estado', EstadoSolicitud::Pendiente->value)->count());
        $this->assertSame(2, SolicitudOrganizacion::count());
    }

    public function test_un_nombre_de_organizacion_ya_existente_es_rechazado(): void
    {
        Organizacion::factory()->create(['nombre' => 'Club Deportivo Sur', 'estado' => 'aprobada']);

        $this->post(route('solicitudes.enviar'), $this->datos(['organizacion_nombre' => 'CLUB DEPORTIVO SUR']))
            ->assertSessionHasErrors(['organizacion_nombre' => 'Ya existe una organización con ese nombre.']);

        $this->assertSame(0, SolicitudOrganizacion::count());
    }

    public function test_un_correo_ya_registrado_como_usuario_es_rechazado(): void
    {
        User::factory()->create(['email' => 'ana@example.com', 'rol' => Rol::Tesorero]);

        $this->post(route('solicitudes.enviar'), $this->datos(['solicitante_correo' => 'Ana@Example.com']))
            ->assertSessionHasErrors(['solicitante_correo' => 'Ese correo ya está registrado en la plataforma.']);

        $this->assertSame(0, SolicitudOrganizacion::count());
    }

    public function test_no_se_envia_ningun_correo_al_solicitar(): void
    {
        $this->post(route('solicitudes.enviar'), $this->datos());

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_las_rutas_publicas_responden_sin_sesion(): void
    {
        $this->get('/')->assertOk()->assertSee(route('solicitudes.formulario'));
        $this->get('/login')->assertOk()->assertSee(route('solicitudes.formulario'));
        $this->get(route('solicitudes.formulario'))
            ->assertOk()
            ->assertSee('name="organizacion_nombre"', false)
            ->assertSee('name="solicitante_nombre"', false)
            ->assertSee('name="solicitante_correo"', false)
            ->assertSee('name="solicitante_telefono"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="nota"', false);
        $this->post(route('solicitudes.enviar'), $this->datos())->assertRedirect(route('solicitudes.enviada'));

        $this->assertGuest();
    }

    public function test_la_confirmacion_sin_un_envio_previo_vuelve_al_formulario(): void
    {
        $this->get(route('solicitudes.enviada'))->assertRedirect(route('solicitudes.formulario'));
    }

    public function test_el_envio_permite_5_solicitudes_por_minuto_por_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('solicitudes.enviar'), $this->datos([
                'organizacion_nombre' => "Organización {$i}",
                'solicitante_correo' => "persona{$i}@example.com",
            ]))->assertRedirect();
        }

        $this->post(route('solicitudes.enviar'), $this->datos(['organizacion_nombre' => 'Sexta', 'solicitante_correo' => 'sexta@example.com']))
            ->assertTooManyRequests();
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'organizacion_nombre' => 'Club Deportivo Sur',
            'solicitante_nombre' => 'Ana Pérez',
            'solicitante_correo' => 'ana@example.com',
            'solicitante_telefono' => '0981000000',
            'nota' => UploadedFile::fake()->create('nota.jpg', 100, 'image/jpeg'),
        ], $cambios);
    }
}
