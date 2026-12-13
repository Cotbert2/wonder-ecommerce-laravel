<?php

namespace App\Exceptions;

class ProductoSinStockException extends TiendaException
{
    public function __construct()
    {
        parent::__construct('El producto no tiene stock disponible');
    }
}
