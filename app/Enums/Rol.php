<?php

namespace App\Enums;

enum Rol: string
{
    case Administrador = 'administrador';
    case Bodeguero = 'bodeguero';
    case Cliente = 'cliente';
}
