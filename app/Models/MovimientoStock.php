<?php

namespace App\Models;

use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimiento::class,
        ];
    }

    #[Scope]
    protected function filtrar(Builder $consulta, array $filtros): void
    {
        // Whole local days, compared on the raw column so the created_at index is still usable.
        $consulta
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $desde) => $q->where('created_at', '>=', Carbon::parse($desde)->startOfDay()))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->where('created_at', '<=', Carbon::parse($hasta)->endOfDay()))
            ->when($filtros['producto_id'] ?? null, fn (Builder $q, int|string $productoId) => $q->where('producto_id', $productoId));

        $direccion = ($filtros['orden'] ?? 'recientes') === 'antiguos' ? 'asc' : 'desc';
        $consulta->orderBy('created_at', $direccion)->orderBy('id', $direccion);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }
}
