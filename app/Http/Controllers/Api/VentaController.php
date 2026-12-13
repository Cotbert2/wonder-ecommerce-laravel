<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VentaService;
use Illuminate\Http\JsonResponse;

class VentaController extends Controller
{
    public function resumen(VentaService $servicio): JsonResponse
    {
        return response()->json($servicio->resumen());
    }
}
