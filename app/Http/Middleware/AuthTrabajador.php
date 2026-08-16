<?php

namespace App\Http\Middleware;

use App\Models\Trabajador;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthTrabajador
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['mensaje' => 'No autenticado.'], 401);
        }

        $trabajador = Trabajador::where('sesion_token', hash('sha256', $token))
            ->where('estado', 'activo')
            ->first();

        if (!$trabajador) {
            // Token inválido o sesión cerrada desde otro dispositivo (sesión única)
            return response()->json(['mensaje' => 'Sesión expirada. Inicia sesión nuevamente.'], 401);
        }

        // Sesión de 12 horas de inactividad (RF 3.1)
        if ($trabajador->updated_at->diffInHours(now()) >= 12) {
            $trabajador->update(['sesion_token' => null]);
            return response()->json(['mensaje' => 'Sesión expirada por inactividad.'], 401);
        }

        // "Tocar" el registro para renovar la ventana de inactividad
        $trabajador->touch();

        // Disponible para los controladores
        $request->attributes->set('trabajador', $trabajador);

        return $next($request);
    }
}