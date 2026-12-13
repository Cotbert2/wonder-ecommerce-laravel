<?php

namespace App\Exceptions;

class StockInsuficienteException extends TiendaException
{
    public function __construct(int $disponible)
    {
        parent::__construct($disponible === 1
            ? 'No hay suficiente stock, queda 1 unidad'
            : "No hay suficiente stock, quedan {$disponible} unidades");
    }
}
