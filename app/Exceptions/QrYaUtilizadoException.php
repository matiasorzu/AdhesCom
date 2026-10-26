<?php

namespace App\Exceptions;

use Carbon\CarbonInterface;
use DomainException;

/**
 * El QR solo puede usarse una vez para el retiro (RN-03).
 */
class QrYaUtilizadoException extends DomainException
{
    public function __construct(public readonly CarbonInterface $retiradaEn)
    {
        parent::__construct("Este QR ya fue utilizado el {$retiradaEn->format('d/m/Y')} a las {$retiradaEn->format('H:i')}.");
    }
}
