<?php

namespace App\Exceptions;

use DomainException;

class CompraYaAnuladaException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Esta compra ya fue anulada.');
    }
}
