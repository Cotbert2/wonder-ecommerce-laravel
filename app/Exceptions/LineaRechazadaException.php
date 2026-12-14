<?php

namespace App\Exceptions;

use App\Models\Producto;

class LineaRechazadaException extends TiendaException
{
    public function __construct(public readonly Producto $producto, TiendaException $motivo)
    {
        parent::__construct("{$producto->nombre}: {$motivo->getMessage()}", 0, $motivo);
    }
}
