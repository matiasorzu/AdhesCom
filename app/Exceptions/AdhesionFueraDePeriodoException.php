<?php

namespace App\Exceptions;

use App\Models\Adhesion;
use DomainException;

/**
 * Se intentó reservar o comprar fuera de las fechas de la adhesión.
 */
class AdhesionFueraDePeriodoException extends DomainException
{
    public function __construct(Adhesion $adhesion)
    {
        parent::__construct('Esta adhesión no está abierta: se puede participar del '
            .$adhesion->fecha_inicio->format('d/m/Y H:i').' al '.$adhesion->fecha_fin->format('d/m/Y H:i').'.');
    }
}
