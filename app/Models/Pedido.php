<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $casts = ['numero' => 'integer'];

    public function lineas(): HasMany
    {
        return $this->hasMany(Compra::class)->orderBy('id');
    }

    public function total(): string
    {
        return number_format((float) $this->lineas->sum('total'), 2, '.', '');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
