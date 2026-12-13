<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class CompraRealizada implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $productoId,
        public int $cantidad,
        public int $stock,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('tienda');
    }
}
