<?php

namespace App\Exceptions;

use App\Models\Adhesion;
use DomainException;

/**
 * Se pidió el reporte final de una adhesión cuya fecha de fin todavía no pasó (RF-12).
 */
class AdhesionNoFinalizadaException extends DomainException
{
    public function __construct(Adhesion $adhesion)
    {
        parent::__construct('Esta adhesión todavía no finalizó. El reporte final estará disponible después del '
            .$adhesion->fecha_fin->format('d/m/Y H:i').'.');
    }
}
