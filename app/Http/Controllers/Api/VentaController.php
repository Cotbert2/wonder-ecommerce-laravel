<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Producto;
use App\Services\AlertaStockService;
use Illuminate\Http\JsonResponse;

class VentaController extends Controller
{
    public function resumen(): JsonResponse
    {
        $desde = now()->subDays(6)->startOfDay();
        $porDia = Compra::query()
            ->where('created_at', '>=', $desde)
            ->get(['created_at', 'total'])
            ->groupBy(fn (Compra $compra) => $compra->created_at->format('Y-m-d'));

        return response()->json([
            'totales' => [
                'compras' => Compra::query()->count(),
                'unidades' => (int) Compra::query()->sum('cantidad'),
                'ingresos' => number_format((float) Compra::query()->sum('total'), 2, '.', ''),
            ],
            'por_dia' => collect(range(0, 6))->map(function (int $dias) use ($desde, $porDia) {
                $fecha = $desde->copy()->addDays($dias)->format('Y-m-d');
                $compras = $porDia->get($fecha, collect());

                return [
                    'fecha' => $fecha,
                    'compras' => $compras->count(),
                    'total' => number_format((float) $compras->sum('total'), 2, '.', ''),
                ];
            }),
            'mas_vendidos' => Compra::query()
                ->selectRaw('nombre_producto, sum(cantidad) as unidades, sum(total) as total')
                ->groupBy('nombre_producto')
                ->orderByDesc('unidades')
                ->orderBy('nombre_producto')
                ->limit(5)
                ->get()
                ->map(fn (Compra $fila) => [
                    'producto' => $fila->nombre_producto,
                    'unidades' => (int) $fila->unidades,
                    'total' => number_format((float) $fila->total, 2, '.', ''),
                ]),
            'stock_bajo' => Producto::query()
                ->where('stock', '<=', AlertaStockService::UMBRAL)
                ->orderBy('stock')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'stock']),
        ]);
    }
}
