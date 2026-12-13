<?php

namespace App\Exceptions;

class StockInvalidoException extends TiendaException
{
    public function __construct()
    {
        parent::__construct('El stock no puede ser negativo');
    }
}
