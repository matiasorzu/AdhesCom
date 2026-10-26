<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Aviso de rechazo de una solicitud de organización. No indica el motivo (RF-02).
 */
class SolicitudRechazadaMail extends Mailable
{
    public function __construct(public string $organizacion)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tu solicitud de organización fue rechazada');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.solicitud-rechazada');
    }
}
