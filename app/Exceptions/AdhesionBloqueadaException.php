<?php

namespace App\Exceptions;

use DomainException;

/**
 * La adhesión tiene unidades que ya no están disponibles (RN-09).
 */
class AdhesionBloqueadaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('La adhesión no puede editarse ni eliminarse porque tiene unidades reservadas, vendidas, retiradas o extraordinarias.');
    }
}
