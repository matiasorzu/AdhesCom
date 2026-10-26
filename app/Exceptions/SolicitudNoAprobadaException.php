<?php

namespace App\Exceptions;

use DomainException;

class SolicitudNoAprobadaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Solo se pueden reenviar las credenciales de una solicitud aprobada.');
    }
}
