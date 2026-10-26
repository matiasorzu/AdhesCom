<?php

namespace App\Exceptions;

use DomainException;

class MotivoAnulacionInvalidoException extends DomainException
{
    public function __construct(int $maximo)
    {
        parent::__construct("El motivo de la anulación es obligatorio y puede tener hasta {$maximo} caracteres.");
    }
}
