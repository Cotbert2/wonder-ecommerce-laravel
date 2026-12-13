<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Producto;

class VentaService
{
    public const DIAS_RESUMEN = 7;

    public const MAS_VENDIDOS = 5;

    public function resumen(): array
    {
        $desde = now()->subDays(self::DIAS_RESUMEN - 1)->startOfDay();
        $porDia = Compra::query()
            ->where('created_at', '>=', $desde)
            ->get(['created_at', 'total'])
            ->groupBy(fn (Compra $compra) => $compra->created_at->format('Y-m-d'));

        return [
            'totales' => [
                'compras' => Compra::query()->count(),
                'unidades' => (int) Compra::query()->sum('cantidad'),
                'ingresos' => $this->importe(Compra::query()->sum('total')),
            ],
            // Days without sales are included so the chart keeps a fixed seven-day axis.
            'por_dia' => collect(range(0, self::DIAS_RESUMEN - 1))->map(function (int $dias) use ($desde, $porDia) {
                $fecha = $desde->copy()->addDays($dias)->format('Y-m-d');
                $compras = $porDia->get($fecha, collect());

                return ['fecha' => $fecha, 'compras' => $compras->count(), 'total' => $this->importe($compras->sum('total'))];
            })->all(),
            'mas_vendidos' => Compra::query()
                ->selectRaw('nombre_producto, sum(cantidad) as unidades, sum(total) as total')
                ->groupBy('nombre_producto')
                ->orderByDesc('unidades')
                ->orderBy('nombre_producto')
                ->limit(self::MAS_VENDIDOS)
                ->get()
                ->map(fn (Compra $fila) => [
                    'producto' => $fila->nombre_producto,
                    'unidades' => (int) $fila->unidades,
                    'total' => $this->importe($fila->total),
                ])->all(),
            'stock_bajo' => Producto::query()
                ->where('stock', '<=', AlertaStockService::UMBRAL)
                ->orderBy('stock')
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'stock'])
                ->toArray(),
        ];
    }

    private function importe(mixed $valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }
}
