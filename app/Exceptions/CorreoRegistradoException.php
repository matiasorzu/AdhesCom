<?php

namespace App\Exceptions;

use DomainException;

/**
 * El correo de un usuario es único en toda la plataforma.
 */
class CorreoRegistradoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ese correo ya está registrado en la plataforma.');
    }
}
