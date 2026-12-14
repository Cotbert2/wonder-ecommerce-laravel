<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\User;
use App\Services\CompraService;
use App\Services\InventarioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    public function run(CompraService $compras, InventarioService $inventario): void
    {
        // Demo history must not email receipts or alerts, nor push events to open browsers.
        config(['mail.default' => 'array', 'broadcasting.default' => 'null']);

        $direcciones = [
            'ana@nexo.test' => 'Av. Principal 100 y Secundaria, Quito',
            'luis@nexo.test' => 'Calle Central 200, Guayaquil',
        ];

        $operaciones = [
            [6, '09:15', 'reponer', 'bodega@nexo.test', 'Mouse Logitech', 10, 'Llegada de proveedor'],
            [6, '11:40', 'comprar', 'ana@nexo.test', 'Teclado Logitech', 1],
            [5, '10:05', 'comprar', 'luis@nexo.test', 'Monitor Samsung', 1],
            [5, '16:30', 'comprar', 'ana@nexo.test', 'Mouse Logitech', 2],
            [4, '12:20', 'comprar', 'luis@nexo.test', 'Audífonos HyperX', 2],
            [4, '17:45', 'retirar', 'bodega@nexo.test', 'SSD Kingston', 1, 'Unidad dañada en bodega'],
            [3, '09:50', 'comprar', 'ana@nexo.test', 'Memoria RAM Kingston', 2],
            [3, '15:10', 'comprar', 'luis@nexo.test', 'Laptop Lenovo IdeaPad', 1],
            [2, '08:30', 'reponer', 'bodega@nexo.test', 'Monitor Samsung', 4, 'Reposición semanal'],
            [2, '13:25', 'comprar', 'ana@nexo.test', 'Audífonos HyperX', 1],
            [1, '10:40', 'comprar', 'luis@nexo.test', 'Computador de escritorio', 1],
            [1, '18:05', 'comprar', 'ana@nexo.test', 'SSD Kingston', 2],
            [1, '20:15', 'pedido', 'ana@nexo.test', ['Monitor Samsung' => 1, 'Teclado Logitech' => 1, 'Mouse Logitech' => 1]],
            [0, '09:00', 'comprar', 'luis@nexo.test', 'Mouse Logitech', 3],
        ];

        $hoy = now();

        try {
            foreach ($operaciones as $operacion) {
                [$dias, $hora, $accion, $email] = $operacion;
                Carbon::setTestNow($hoy->copy()->subDays($dias)->setTimeFromTimeString($hora));
                $usuario = User::query()->where('email', $email)->firstOrFail();

                match ($accion) {
                    'pedido' => $compras->confirmarPedido($usuario, $this->lineasDe($operacion[4]), $direcciones[$email]),
                    'comprar' => $compras->comprar($this->producto($operacion[4]), $usuario, $operacion[5], $direcciones[$email]),
                    'reponer' => $inventario->reponer($this->producto($operacion[4]), $usuario, $operacion[5], $operacion[6]),
                    'retirar' => $inventario->retirar($this->producto($operacion[4]), $usuario, $operacion[5], $operacion[6]),
                };
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    private function producto(string $nombre): Producto
    {
        return Producto::query()->where('nombre', $nombre)->firstOrFail();
    }

    private function lineasDe(array $cantidades): array
    {
        $lineas = [];

        foreach ($cantidades as $nombre => $cantidad) {
            $lineas[$this->producto($nombre)->id] = $cantidad;
        }

        return $lineas;
    }
}
