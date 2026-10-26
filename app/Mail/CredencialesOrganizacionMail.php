<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Credenciales del administrador de una organización aprobada.
 * La contraseña provisoria solo viaja en este correo; en la base se guarda hasheada.
 */
class CredencialesOrganizacionMail extends Mailable
{
    public function __construct(
        public string $organizacion,
        public string $correo,
        public string $contrasena,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu organización fue aprobada');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.credenciales-organizacion');
    }
}
