<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Mail\CredencialesOrganizacionMail;
use App\Mail\CredencialesUsuarioMail;
use App\Mail\SolicitudRechazadaMail;
use Tests\TestCase;

class CorreosOrganizacionTest extends TestCase
{
    public function test_el_correo_de_credenciales_tiene_la_organizacion_el_usuario_la_contrasena_y_el_login(): void
    {
        $correo = new CredencialesOrganizacionMail('Club Deportivo <Sur>', 'admin@example.com', 'Xy7#provisoria');

        $correo->assertHasSubject('Tu organización fue aprobada');
        $correo->assertSeeInHtml('Club Deportivo &lt;Sur&gt;', false);
        $correo->assertSeeInHtml('admin@example.com');
        $correo->assertSeeInHtml('Xy7#provisoria');
        $correo->assertSeeInHtml(route('login'));
    }

    public function test_el_correo_de_credenciales_de_usuario_tiene_la_organizacion_el_rol_el_usuario_la_contrasena_y_el_login(): void
    {
        $correo = new CredencialesUsuarioMail('Club Deportivo <Sur>', 'Ana <Pérez>', Rol::EncargadoRetiro, 'ana@example.com', 'Xy7#provisoria');

        $correo->assertHasSubject('Tu usuario en Club Deportivo <Sur>');
        $correo->assertSeeInHtml('Club Deportivo &lt;Sur&gt;', false);
        $correo->assertSeeInHtml('Ana &lt;Pérez&gt;', false);
        $correo->assertSeeInHtml('Encargado de retiro');
        $correo->assertSeeInHtml('ana@example.com');
        $correo->assertSeeInHtml('Xy7#provisoria');
        $correo->assertSeeInHtml(route('login'));
    }

    public function test_el_correo_de_rechazo_no_indica_el_motivo(): void
    {
        $correo = new SolicitudRechazadaMail('Club Deportivo Sur');

        $correo->assertHasSubject('Tu solicitud de organización fue rechazada');
        $correo->assertSeeInHtml('Club Deportivo Sur');
        $correo->assertSeeInHtml('fue rechazada');
        $correo->assertDontSeeInHtml('motivo');
        $correo->assertDontSeeInHtml('Motivo');
    }
}
