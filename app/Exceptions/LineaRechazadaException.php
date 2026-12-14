<?php

namespace App\Exceptions;

class LineaRechazadaException extends TiendaException
{
    public function __construct(string $producto, TiendaException $motivo)
    {
        parent::__construct("{$producto}: {$motivo->getMessage()}", 0, $motivo);
    }
}
