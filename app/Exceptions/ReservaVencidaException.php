<?php

namespace App\Exceptions;

use DomainException;

/**
 * La reserva no existe o venció antes de confirmar la compra (RN-11).
 */
class ReservaVencidaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Tu reserva venció o ya no es válida. Volvé a elegir las unidades.');
    }
}
