<?php

namespace App\Services\Concerns;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Contraseña provisoria y envío de correos tolerante a fallos.
 * La contraseña en texto plano solo existe en memoria y en el correo.
 */
trait EnviaCredenciales
{
    private function contrasenaProvisoria(): string
    {
        return Str::password(12);
    }

    /**
     * Se llama después de confirmar la transacción: si falla, lo ya guardado se mantiene.
     */
    private function enviar(string $destinatario, Mailable $correo): bool
    {
        try {
            Mail::to($destinatario)->send($correo);

            return true;
        } catch (Throwable $e) {
            // Sin el contenido del correo: incluiría la contraseña provisoria.
            Log::error('No se pudo enviar el correo.', [
                'destinatario' => $destinatario,
                'correo' => $correo::class,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
