<?php

namespace Database\Seeders;

use App\Models\ImagenProducto;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductosSeeder extends Seeder
{
    public function run(): void
    {
        $articulos = [
            ['Laptop Lenovo IdeaPad', 'Ryzen 5, 16 GB RAM, SSD 512 GB', 650, 5, [7888648, 8092468]],
            ['Computador de escritorio', 'Ryzen 7, 16 GB RAM, SSD 1 TB', 850, 4, [6804098, 10684919]],
            ['Monitor Samsung', 'Monitor Full HD de 24 pulgadas', 150, 8, [1714203, 5380589, 6476568]],
            ['Audífonos HyperX', 'Audífonos gamer con micrófono', 55, 10, [16168353, 7858756, 7862492]],
            ['Teclado Logitech', 'Teclado mecánico retroiluminado', 45, 12, [671629, 841228, 920631]],
            ['Mouse Logitech', 'Mouse inalámbrico', 25, 15, [14363329, 15601241, 2272759]],
            ['Memoria RAM Kingston', 'DDR4 de 16 GB', 50, 10, [23941163, 34006659, 40933989]],
            ['SSD Kingston', 'SSD NVMe de 1 TB', 85, 6, [5222605, 35984425]],
        ];

        foreach ($articulos as [$nombre, $descripcion, $precio, $stock, $fotos]) {
            $producto = Producto::firstOrCreate(['nombre' => $nombre], [
                'descripcion' => $descripcion,
                'precio' => $precio,
                'stock' => $stock,
            ]);

            if ($producto->imagenes()->exists()) {
                continue;
            }

            // Free Pexels photos: they need internet, and the store falls back to its illustration when one fails to load.
            foreach ($fotos as $orden => $foto) {
                $imagen = new ImagenProducto;
                $imagen->producto_id = $producto->id;
                $imagen->url = "https://images.pexels.com/photos/{$foto}/pexels-photo-{$foto}.jpeg?auto=compress&cs=tinysrgb&w=1200";
                $imagen->orden = $orden;
                $imagen->save();
            }
        }
    }
}
