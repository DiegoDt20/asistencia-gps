<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Marcacion;
use App\Models\Permiso;
use App\Models\Trabajador;
use App\Models\Urgencia;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Contadores del dashboard
     */
    public function resumen()
    {
        $hoy = now()->toDateString();
        $activos = Trabajador::where('estado', 'activo')->count();

        $conIngreso = Marcacion::where('fecha', $hoy)->where('tipo', 'INGRESO')
            ->distinct('trabajador_id')->count('trabajador_id');
        $conSalida = Marcacion::where('fecha', $hoy)->whereIn('tipo', ['SALIDA', 'URGENCIA'])
            ->distinct('trabajador_id')->count('trabajador_id');
        $tardanzas = Marcacion::where('fecha', $hoy)->where('etiqueta', 'TARDANZA')->count();

        return response()->json([
            'fecha' => now()->format('d/m/Y'),
            'trabajadores_activos' => $activos,
            'marcaron_ingreso' => $conIngreso,
            'trabajando_ahora' => max(0, $conIngreso - $conSalida),
            'sin_marcar' => max(0, $activos - $conIngreso),
            'tardanzas_hoy' => $tardanzas,
            'permisos_pendientes' => Permiso::where('estado', 'pendiente')->count(),
            'urgencias_pendientes' => Urgencia::where('estado', 'pendiente')->count(),
            'urgencias_no_justificadas' => Urgencia::where('estado', 'no_justificada')->count(),
            'urgencias_mes' => Urgencia::whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)->count(),
        ]);
    }

    /**
     * Mapa "Ahora": última marcación de cada trabajador hoy (RF 9.1)
     */
    public function mapaAhora()
    {
        $hoy = now()->toDateString();

        $ultimas = Marcacion::with('trabajador:id,dni,nombres,apellidos')
            ->where('fecha', $hoy)
            ->orderByDesc('hora_servidor')
            ->get()
            ->unique('trabajador_id');

        return response()->json([
            'puntos' => $ultimas->map(function ($m) {
                $minutos = (int) $m->hora_servidor->diffInMinutes(now());

                // Color según estado (RF 9.1)
                $color = match (true) {
                    $minutos > 120 => 'gris',
                    $m->tipo === 'URGENCIA' => 'rojo',
                    $m->tipo === 'BREAK_INICIO' => 'amarillo',
                    $m->tipo === 'SALIDA' => 'gris',
                    default => 'verde',
                };

                return [
                    'trabajador_id' => $m->trabajador_id,
                    'nombre' => $m->trabajador->nombres . ' ' . $m->trabajador->apellidos,
                    'iniciales' => strtoupper(substr($m->trabajador->nombres, 0, 1) . substr($m->trabajador->apellidos, 0, 1)),
                    'dni' => $m->trabajador->dni,
                    'lat' => (float) $m->latitud,
                    'lng' => (float) $m->longitud,
                    'precision' => (float) $m->precision_gps,
                    'tipo' => $m->tipo,
                    'hora' => $m->hora_servidor->format('h:i A'),
                    'hace_minutos' => $minutos,
                    'color' => $color,
                    'foto' => $m->foto_path ? asset('storage/' . $m->foto_path) : null,
                ];
            })->values(),
        ]);
    }

    /**
     * Mapa histórico: puntos de un período (RF 9.3)
     */
    public function mapaHistorico(Request $request)
    {
        $datos = $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'trabajador_id' => ['nullable', 'exists:trabajadores,id'],
        ]);

        $query = Marcacion::with('trabajador:id,nombres,apellidos')
            ->whereBetween('fecha', [$datos['desde'], $datos['hasta']]);

        if (!empty($datos['trabajador_id'])) {
            $query->where('trabajador_id', $datos['trabajador_id']);
        }

        $marcaciones = $query->orderBy('hora_servidor')->limit(1000)->get();

        // Agrupado por trabajador para dibujar el recorrido
        $recorridos = $marcaciones->groupBy('trabajador_id')->map(fn ($ms) => [
            'trabajador' => $ms->first()->trabajador->nombres . ' ' . $ms->first()->trabajador->apellidos,
            'puntos' => $ms->map(fn ($m) => [
                'lat' => (float) $m->latitud,
                'lng' => (float) $m->longitud,
                'tipo' => $m->tipo,
                'fecha' => $m->fecha->format('d/m/Y'),
                'hora' => $m->hora_servidor->format('h:i A'),
                'precision' => (float) $m->precision_gps,
            ])->values(),
        ])->values();

        return response()->json([
            'total_puntos' => $marcaciones->count(),
            'recorridos' => $recorridos,
        ]);
    }

    /**
     * Logs de auditoría (RF 10.3)
     */
    public function auditoria(Request $request)
    {
        $query = Auditoria::with('admin:id,name');

        if ($request->filled('accion')) {
            $query->where('accion', 'like', '%' . $request->accion . '%');
        }
        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        $logs = $query->orderByDesc('id')->paginate(30);

        return response()->json($logs->through(fn ($l) => [
            'fecha' => $l->created_at->format('d/m/Y h:i A'),
            'admin' => $l->admin_nombre,
            'accion' => str_replace('_', ' ', $l->accion),
            'entidad' => $l->entidad,
            'entidad_id' => $l->entidad_id,
            'motivo' => $l->motivo,
            'ip' => $l->ip,
        ]));
    }

    /**
     * Configuración del sistema (RF 5.2, 5.3)
     */
    public function configuracion()
    {
        return response()->json([
            'configuraciones' => \App\Models\Configuracion::orderBy('id')->get(['clave', 'valor', 'descripcion']),
        ]);
    }

    public function guardarConfiguracion(Request $request)
    {
        $datos = $request->validate([
            'clave' => ['required', 'exists:configuraciones,clave'],
            'valor' => ['required', 'string', 'max:50'],
        ]);

        $anterior = \App\Models\Configuracion::get($datos['clave']);
        \App\Models\Configuracion::set($datos['clave'], $datos['valor']);

        Auditoria::registrar('cambiar_configuracion', 'configuracion', null,
            [$datos['clave'] => $anterior], [$datos['clave'] => $datos['valor']]);

        return response()->json(['mensaje' => 'Configuración actualizada.']);
    }
}
