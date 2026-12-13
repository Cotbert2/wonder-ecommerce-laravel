<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $articulos = [
            ['Laptop Lenovo IdeaPad', 'Ryzen 5, 16 GB RAM, SSD 512 GB', 650, 5],
            ['Computador de escritorio', 'Ryzen 7, 16 GB RAM, SSD 1 TB', 850, 4],
            ['Monitor Samsung', 'Monitor Full HD de 24 pulgadas', 150, 8],
            ['Audífonos HyperX', 'Audífonos gamer con micrófono', 55, 10],
            ['Teclado Logitech', 'Teclado mecánico retroiluminado', 45, 12],
            ['Mouse Logitech', 'Mouse inalámbrico', 25, 15],
            ['Memoria RAM Kingston', 'DDR4 de 16 GB', 50, 10],
            ['SSD Kingston', 'SSD NVMe de 1 TB', 85, 6],
        ];

        foreach ($articulos as [$nombre, $descripcion, $precio, $stock]) {
            Producto::create([
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'precio' => $precio,
                'stock' => $stock,
            ]);
        }
    }
}
