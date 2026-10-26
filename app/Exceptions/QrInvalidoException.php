<?php

namespace App\Exceptions;

use DomainException;

/**
 * El código no existe o es de otra organización; el mensaje es el mismo
 * para no revelar si existe en otra organización (RN-05).
 */
class QrInvalidoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El código QR no es válido.');
    }
}
