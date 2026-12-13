<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class ProductoCreado implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(
        public int $productoId,
        public string $nombre,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('tienda');
    }
}
