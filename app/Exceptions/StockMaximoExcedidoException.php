<?php

namespace App\Exceptions;

class StockMaximoExcedidoException extends TiendaException
{
    public function __construct(int $maximo)
    {
        parent::__construct("El stock no puede superar {$maximo} unidades");
    }
}
