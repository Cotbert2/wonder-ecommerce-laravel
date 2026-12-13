<?php

namespace App\Exceptions;

class DatoObligatorioException extends TiendaException
{
    public function __construct(string $campo)
    {
        parent::__construct("El campo {$campo} es obligatorio");
    }
}
