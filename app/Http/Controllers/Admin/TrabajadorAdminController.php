<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Trabajador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TrabajadorAdminController extends Controller
{
    /**
     * Listar trabajadores (con búsqueda por nombre o DNI)
     */
    public function index(Request $request)
    {
        $query = Trabajador::query();

        if ($request->filled('buscar')) {
            $b = $request->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('dni', 'like', "%{$b}%")
                  ->orWhere('nombres', 'like', "%{$b}%")
                  ->orWhere('apellidos', 'like', "%{$b}%");
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        return response()->json(
            $query->orderBy('apellidos')->paginate(20)
        );
    }

    /**
     * Alta de trabajador (RF 4.1): genera PIN temporal visible UNA sola vez
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'dni' => ['required', 'digits:8', 'unique:trabajadores,dni'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:15'],
            'area' => ['nullable', 'string', 'max:100'],
            'fecha_ingreso' => ['required', 'date'],
        ], [
            'dni.unique' => 'Ya existe un trabajador con ese DNI.',
        ]);

        // PIN temporal aleatorio de 6 dígitos
        $pinTemporal = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $trabajador = Trabajador::create([
            ...$datos,
            'pin_hash' => Hash::make($pinTemporal),
            'pin_temporal' => true,
            'estado' => 'activo',
        ]);

        Auditoria::registrar('crear_trabajador', 'trabajador', $trabajador->id,
            null, ['dni' => $trabajador->dni, 'nombre' => $trabajador->nombreCompleto()]);

        return response()->json([
            'mensaje' => 'Trabajador creado. Comunica el PIN temporal por un canal seguro. NO volverá a mostrarse.',
            'trabajador' => $trabajador->only(['id', 'dni', 'nombres', 'apellidos']),
            'pin_temporal' => $pinTemporal, // visible SOLO en esta respuesta (RF 4.1)
        ], 201);
    }

    /**
     * Edición (RF 4.2): SOLO teléfono, área. DNI y nombres NO se tocan.
     */
    public function update(Request $request, Trabajador $trabajador)
    {
        $datos = $request->validate([
            'telefono' => ['nullable', 'string', 'max:15'],
            'area' => ['nullable', 'string', 'max:100'],
            'motivo' => ['required', 'string', 'max:255'],
        ], [
            'motivo.required' => 'Debes indicar el motivo del cambio.',
        ]);

        $anterior = $trabajador->only(['telefono', 'area']);

        $trabajador->update([
            'telefono' => $datos['telefono'] ?? $trabajador->telefono,
            'area' => $datos['area'] ?? $trabajador->area,
        ]);

        Auditoria::registrar('editar_trabajador', 'trabajador', $trabajador->id,
            $anterior, $trabajador->only(['telefono', 'area']), $datos['motivo']);

        return response()->json(['mensaje' => 'Trabajador actualizado.']);
    }

    /**
     * Cambiar estado: archivar / suspender / reactivar (RF 4.3)
     */
    public function cambiarEstado(Request $request, Trabajador $trabajador)
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:activo,suspendido,archivado'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $anterior = $trabajador->estado;
        $trabajador->update([
            'estado' => $datos['estado'],
            'sesion_token' => null, // cierra sesión activa de inmediato
        ]);

        Auditoria::registrar('cambiar_estado_trabajador', 'trabajador', $trabajador->id,
            ['estado' => $anterior], ['estado' => $datos['estado']], $datos['motivo']);

        return response()->json(['mensaje' => "Estado cambiado a {$datos['estado']}."]);
    }

    /**
     * Resetear PIN (RF 3.3): genera PIN temporal visible UNA sola vez
     */
    public function resetearPin(Trabajador $trabajador)
    {
        $pinTemporal = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $trabajador->update([
            'pin_hash' => Hash::make($pinTemporal),
            'pin_temporal' => true,
            'sesion_token' => null,
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
        ]);

        Auditoria::registrar('resetear_pin', 'trabajador', $trabajador->id);

        return response()->json([
            'mensaje' => 'PIN reseteado. Comunícalo por un canal seguro. NO volverá a mostrarse.',
            'pin_temporal' => $pinTemporal,
        ]);
    }

    /**
     * Desbloquear cuenta (RF 3.2)
     */
    public function desbloquear(Trabajador $trabajador)
    {
        $trabajador->update(['intentos_fallidos' => 0, 'bloqueado_hasta' => null]);
        Auditoria::registrar('desbloquear_cuenta', 'trabajador', $trabajador->id);
        return response()->json(['mensaje' => 'Cuenta desbloqueada.']);
    }

    /**
     * Detalle de un trabajador con sus marcaciones recientes
     */
    public function show(Trabajador $trabajador)
    {
        return response()->json([
            'trabajador' => $trabajador,
            'marcaciones_recientes' => $trabajador->marcaciones()
                ->orderByDesc('fecha')->orderByDesc('hora_servidor')
                ->limit(20)->get(),
        ]);
    }
}
