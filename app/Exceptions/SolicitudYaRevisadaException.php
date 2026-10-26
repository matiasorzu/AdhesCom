<?php

namespace App\Exceptions;

use DomainException;

class SolicitudYaRevisadaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Esta solicitud ya fue revisada.');
    }
}
