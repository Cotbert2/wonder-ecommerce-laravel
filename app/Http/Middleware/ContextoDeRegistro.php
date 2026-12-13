<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ContextoDeRegistro
{
    public function handle(Request $request, Closure $next): Response
    {
        // Generated server-side on purpose: a client supplied id could be forged or inject text into the logs.
        $idSolicitud = (string) Str::uuid();

        Log::shareContext(array_filter([
            'request_id' => $idSolicitud,
            'usuario' => auth('api')->id(),
        ]));

        $respuesta = $next($request);
        $respuesta->headers->set('X-Request-Id', $idSolicitud);

        return $respuesta;
    }
}
