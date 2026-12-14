<?php

namespace App\Exceptions;

class DemasiadasImagenesException extends TiendaException
{
    public function __construct(int $maximo)
    {
        parent::__construct('Un producto admite como máximo '.$maximo.' imágenes');
    }
}
