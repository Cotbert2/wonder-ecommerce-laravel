<?php

namespace App\Enums;

enum TipoMovimiento: string
{
    case Reposicion = 'reposicion';
    case Retiro = 'retiro';
    case Venta = 'venta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Reposicion => 'Reposición',
            self::Retiro => 'Retiro',
            self::Venta => 'Venta',
        };
    }
}
