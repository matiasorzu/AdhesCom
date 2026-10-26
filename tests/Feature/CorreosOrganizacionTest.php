<?php

namespace Tests\Feature;

use App\Mail\CredencialesOrganizacionMail;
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
