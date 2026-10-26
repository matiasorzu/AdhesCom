<?php

namespace App\Mail;

use App\Enums\Rol;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Credenciales de un usuario creado por el administrador de su organización.
 * La contraseña provisoria solo viaja en este correo; en la base se guarda hasheada.
 */
class CredencialesUsuarioMail extends Mailable
{
    public function __construct(
        public string $organizacion,
        public string $nombre,
        public Rol $rol,
        public string $correo,
        public string $contrasena,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu usuario en '.$this->organizacion);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.credenciales-usuario');
    }
}
