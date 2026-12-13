<?php

namespace App\Exceptions;

class PrecioInvalidoException extends TiendaException
{
    public function __construct()
    {
        parent::__construct('El precio debe ser mayor que cero');
    }
}
