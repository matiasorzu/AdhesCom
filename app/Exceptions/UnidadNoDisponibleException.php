<?php

namespace App\Exceptions;

use DomainException;

/**
 * Alguna de las unidades elegidas no existe o ya no puede reservarse (RN-11).
 */
class UnidadNoDisponibleException extends DomainException
{
    /**
     * @param  array<int>  $numeros
     */
    public function __construct(public readonly array $numeros)
    {
        parent::__construct('Estas unidades ya no están disponibles: '.implode(', ', $numeros).'. Elegí otras e intentá de nuevo.');
    }
}
