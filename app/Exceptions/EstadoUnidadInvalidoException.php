<?php

namespace App\Exceptions;

use DomainException;

class EstadoUnidadInvalidoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El estado de unidad indicado no es válido.');
    }
}
