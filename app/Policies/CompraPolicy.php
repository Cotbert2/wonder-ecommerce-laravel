<?php

namespace App\Policies;

use App\Models\Compra;
use App\Models\User;

class CompraPolicy
{
    public function view(User $usuario, Compra $compra): bool
    {
        return $compra->user_id === $usuario->id;
    }
}
