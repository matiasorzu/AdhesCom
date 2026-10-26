<?php

namespace App\Exceptions;

use DomainException;

class CompraRetiradaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('No se puede anular una compra ya retirada.');
    }
}
