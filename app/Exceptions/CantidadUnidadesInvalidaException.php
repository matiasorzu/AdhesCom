<?php

namespace App\Exceptions;

use DomainException;

/**
 * La operación no respeta el rango de unidades por compra (RN-10).
 */
class CantidadUnidadesInvalidaException extends DomainException
{
    public function __construct(int $maximo)
    {
        parent::__construct("Tenés que elegir entre 1 y {$maximo} unidades por compra.");
    }
}
