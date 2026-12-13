<?php

namespace App\Exceptions;

class TotalExcedidoException extends TiendaException
{
    public function __construct(float $maximo)
    {
        parent::__construct('El total de la compra no puede superar $'.number_format($maximo, 2, '.', ','));
    }
}
