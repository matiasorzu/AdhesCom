<?php

namespace App\Exceptions;

use DomainException;

class RolNoPermitidoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Solo se pueden crear usuarios con rol Tesorero o Encargado de retiro.');
    }
}
