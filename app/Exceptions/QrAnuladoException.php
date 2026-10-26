<?php

namespace App\Exceptions;

use DomainException;

/**
 * El QR de una compra anulada ya no sirve para el retiro. No expone el motivo.
 */
class QrAnuladoException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Esta compra fue anulada y no puede retirarse.');
    }
}
