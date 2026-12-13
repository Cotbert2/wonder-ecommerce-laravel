<?php

namespace App\Exceptions;

class CantidadInvalidaException extends TiendaException
{
    public function __construct()
    {
        parent::__construct('La cantidad debe ser mayor que cero');
    }
}
