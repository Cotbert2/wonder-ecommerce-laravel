<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'El correo no tiene un formato válido.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        $token = auth('api')->attempt($credenciales);

        if (! $token) {
            Log::channel('tienda')->warning('Inicio de sesión fallido', ['email' => $credenciales['email'], 'ip' => $request->ip()]);

            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        Log::channel('tienda')->info('Inicio de sesión', ['usuario' => auth('api')->id(), 'ip' => $request->ip()]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'usuario' => $this->datosDe(auth('api')->user()),
        ]);
    }

    public function me(): JsonResponse
    {
        return response()->json($this->datosDe(auth('api')->user()));
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    private function datosDe(User $usuario): array
    {
        return [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol->value,
        ];
    }
}
