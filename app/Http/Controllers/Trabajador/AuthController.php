<?php

namespace App\Http\Controllers\Trabajador;

use App\Http\Controllers\Controller;
use App\Models\Trabajador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Login con DNI + PIN (RF 3.1)
     */
    public function login(Request $request)
    {
        $request->validate([
            'dni' => ['required', 'digits:8'],
            'pin' => ['required', 'digits:6'],
        ], [
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos.',
            'pin.digits' => 'El PIN debe tener exactamente 6 dígitos.',
        ]);

        $trabajador = Trabajador::where('dni', $request->dni)->first();

        // Mensaje genérico: no revelamos si el DNI existe o no
        if (!$trabajador) {
            return response()->json(['mensaje' => 'DNI o PIN incorrecto.'], 401);
        }

        // Estado del trabajador (RF 4.3, caso suspendido)
        if ($trabajador->estado === 'archivado') {
            return response()->json(['mensaje' => 'Cuenta no disponible. Contacta al administrador.'], 403);
        }
        if ($trabajador->estado === 'suspendido') {
            return response()->json(['mensaje' => 'Cuenta suspendida. Contacta al administrador.'], 403);
        }

        // Bloqueo temporal por intentos fallidos (RF 3.2)
        if ($trabajador->estaBloqueado()) {
            $minutos = (int) ceil(now()->diffInSeconds($trabajador->bloqueado_hasta) / 60);
            return response()->json([
                'mensaje' => "Cuenta bloqueada temporalmente. Inténtalo en {$minutos} minuto(s).",
            ], 429);
        }

        // Verificar PIN
        if (!Hash::check($request->pin, $trabajador->pin_hash)) {
            $trabajador->increment('intentos_fallidos');

            // 5 intentos fallidos → bloqueo 15 minutos
            if ($trabajador->intentos_fallidos >= 5) {
                $trabajador->update([
                    'bloqueado_hasta' => now()->addMinutes(15),
                    'intentos_fallidos' => 0,
                ]);
                return response()->json([
                    'mensaje' => 'Demasiados intentos fallidos. Cuenta bloqueada por 15 minutos.',
                ], 429);
            }

            return response()->json(['mensaje' => 'DNI o PIN incorrecto.'], 401);
        }

        // Login exitoso: resetear contador
        $trabajador->intentos_fallidos = 0;
        $trabajador->bloqueado_hasta = null;

        // Sesión única (RF 3.1): nuevo token invalida el dispositivo anterior
        $token = Str::random(60);
        $trabajador->sesion_token = hash('sha256', $token);

        // Detección de dispositivo (RF 3.4)
        $fingerprint = $request->header('X-Device-Fingerprint');
        $dispositivoNuevo = false;

        if ($fingerprint) {
            if ($trabajador->dispositivo_fingerprint === null) {
                // Primer login: registrar dispositivo
                $trabajador->dispositivo_fingerprint = $fingerprint;
                $trabajador->dispositivo_info = $request->userAgent();
                $trabajador->dispositivo_registrado_en = now();
            } elseif ($trabajador->dispositivo_fingerprint !== $fingerprint) {
                // Cambio de dispositivo: no bloquea, solo se alertará al admin
                $dispositivoNuevo = true;
                $trabajador->dispositivo_fingerprint = $fingerprint;
                $trabajador->dispositivo_info = $request->userAgent();
                $trabajador->dispositivo_registrado_en = now();
            }
        }

        // Consentimiento de datos (RF 14.1): primera vez
        $requiereConsentimiento = $trabajador->consentimiento_datos_en === null;

        $trabajador->save();

        return response()->json([
            'mensaje' => 'Bienvenido, ' . $trabajador->nombres,
            'token' => $token,
            'trabajador' => [
                'id' => $trabajador->id,
                'nombres' => $trabajador->nombres,
                'apellidos' => $trabajador->apellidos,
                'dni' => $trabajador->dni,
            ],
            'debe_cambiar_pin' => $trabajador->pin_temporal,
            'requiere_consentimiento' => $requiereConsentimiento,
            'dispositivo_nuevo' => $dispositivoNuevo,
        ]);
    }

    /**
     * Aceptar consentimiento de tratamiento de datos (Ley 29733)
     */
    public function aceptarConsentimiento(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');
        $trabajador->update(['consentimiento_datos_en' => now()]);

        return response()->json(['mensaje' => 'Consentimiento registrado.']);
    }

    /**
     * Cambio de PIN (obligatorio si pin_temporal, o voluntario)
     */
    public function cambiarPin(Request $request)
    {
        $request->validate([
            'pin_actual' => ['required', 'digits:6'],
            'pin_nuevo' => ['required', 'digits:6', 'different:pin_actual'],
            'pin_nuevo_confirmacion' => ['required', 'same:pin_nuevo'],
        ], [
            'pin_nuevo.different' => 'El nuevo PIN debe ser distinto al actual.',
            'pin_nuevo_confirmacion.same' => 'La confirmación no coincide.',
        ]);

        $trabajador = $request->attributes->get('trabajador');

        if (!Hash::check($request->pin_actual, $trabajador->pin_hash)) {
            return response()->json(['mensaje' => 'El PIN actual es incorrecto.'], 401);
        }

        $trabajador->update([
            'pin_hash' => Hash::make($request->pin_nuevo),
            'pin_temporal' => false,
        ]);

        return response()->json(['mensaje' => 'PIN actualizado correctamente.']);
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');
        $trabajador->update(['sesion_token' => null]);

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    /**
     * Solicitar reseteo de PIN (RF 3.3): genera solicitud para el admin
     */
    public function olvidePinSolicitar(Request $request)
    {
        $request->validate(['dni' => ['required', 'digits:8']]);

        $trabajador = Trabajador::where('dni', $request->dni)
            ->where('estado', 'activo')
            ->first();

        // Respuesta idéntica exista o no (no filtramos DNIs válidos)
        if ($trabajador) {
            $trabajador->update(['pin_temporal' => true]); // marca visible en panel admin
        }

        return response()->json([
            'mensaje' => 'Solicitud registrada. El administrador te contactará con un PIN temporal.',
        ]);
    }
}