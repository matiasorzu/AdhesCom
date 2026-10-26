<?php

namespace App\Exceptions;

use DomainException;

/**
 * Alguna unidad de la compra no está vendida; no hay retiro parcial (RN-04).
 */
class CompraNoRetirableException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Las unidades de esta compra no están en condiciones de retirarse.');
    }
}
