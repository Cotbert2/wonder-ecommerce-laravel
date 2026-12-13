<?php

namespace App\Exceptions;

class RetiroExcedeStockException extends TiendaException
{
    public function __construct(int $disponible)
    {
        parent::__construct($disponible === 1
            ? 'No se puede retirar más de lo disponible, queda 1 unidad'
            : "No se puede retirar más de lo disponible, quedan {$disponible} unidades");
    }
}
