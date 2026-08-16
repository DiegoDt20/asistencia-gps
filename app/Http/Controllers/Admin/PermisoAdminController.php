<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Permiso;
use App\Models\Trabajador;
use App\Models\Urgencia;
use Illuminate\Http\Request;

class PermisoAdminController extends Controller
{
    /**
     * Bandeja de permisos con contador de pendientes (RF 6.6)
     */
    public function index(Request $request)
    {
        $query = Permiso::with('trabajador:id,dni,nombres,apellidos');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('trabajador_id')) {
            $query->where('trabajador_id', $request->trabajador_id);
        }

        $permisos = $query->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'pendientes' => Permiso::where('estado', 'pendiente')->count(),
            'permisos' => $permisos->through(fn ($p) => [
                'id' => $p->id,
                'trabajador' => $p->trabajador->nombres . ' ' . $p->trabajador->apellidos,
                'dni' => $p->trabajador->dni,
                'tipo' => ucfirst($p->tipo),
                'desde' => $p->fecha_inicio->format('d/m/Y'),
                'hasta' => $p->fecha_fin->format('d/m/Y'),
                'horario' => $p->dia_completo ? 'Día completo' : "{$p->hora_inicio} - {$p->hora_fin}",
                'descripcion' => $p->descripcion,
                'documento' => $p->documento_path ? asset('storage/' . $p->documento_path) : null,
                'estado' => $p->estado,
                'excepcional' => $p->es_excepcional,
                'retroactivo' => $p->es_retroactivo,
                'solicitado' => $p->created_at->format('d/m/Y h:i A'),
            ]),
        ]);
    }

    /**
     * Aprobar permiso (RF 6.6)
     */
    public function aprobar(Request $request, Permiso $permiso)
    {
        if (!$permiso->estaPendiente()) {
            return response()->json(['mensaje' => 'Este permiso ya fue resuelto.'], 422);
        }

        $datos = $request->validate([
            'comentario' => ['nullable', 'string', 'max:255'],
        ]);

        $permiso->update([
            'estado' => 'aprobado',
            'comentario_admin' => $datos['comentario'] ?? null,
            'resuelto_por_admin_id' => $request->user()->id,
            'resuelto_en' => now(),
        ]);

        Auditoria::registrar('aprobar_permiso', 'permiso', $permiso->id,
            ['estado' => 'pendiente'], ['estado' => 'aprobado'], $datos['comentario'] ?? null);

        return response()->json(['mensaje' => 'Permiso aprobado.']);
    }

    /**
     * Rechazar permiso: motivo OBLIGATORIO (RF 6.6)
     */
    public function rechazar(Request $request, Permiso $permiso)
    {
        if (!$permiso->estaPendiente()) {
            return response()->json(['mensaje' => 'Este permiso ya fue resuelto.'], 422);
        }

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ], [
            'motivo.required' => 'Debes indicar el motivo del rechazo.',
        ]);

        $permiso->update([
            'estado' => 'rechazado',
            'motivo_rechazo' => $datos['motivo'],
            'resuelto_por_admin_id' => $request->user()->id,
            'resuelto_en' => now(),
        ]);

        Auditoria::registrar('rechazar_permiso', 'permiso', $permiso->id,
            ['estado' => 'pendiente'], ['estado' => 'rechazado'], $datos['motivo']);

        return response()->json(['mensaje' => 'Permiso rechazado.']);
    }

    /**
     * Crear permiso desde el panel (RF 6.5 excepcional / RF 6.7 retroactivo)
     */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'trabajador_id' => ['required', 'exists:trabajadores,id'],
            'tipo' => ['required', 'in:salud,personal,familiar,comision,vacaciones,otros'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'dia_completo' => ['required', 'boolean'],
            'hora_inicio' => ['nullable', 'required_if:dia_completo,false', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'required_if:dia_completo,false', 'date_format:H:i'],
            'descripcion' => ['required', 'string', 'max:500'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        $anticipacion = (int) \App\Models\Configuracion::get('permiso_anticipacion', '10');
        $esRetroactivo = $datos['fecha_inicio'] < now()->toDateString();
        $esExcepcional = !$esRetroactivo && $datos['fecha_inicio'] < now()->addDays($anticipacion)->toDateString();

        $permiso = Permiso::create([
            'trabajador_id' => $datos['trabajador_id'],
            'tipo' => $datos['tipo'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'dia_completo' => $datos['dia_completo'],
            'hora_inicio' => $datos['dia_completo'] ? null : $datos['hora_inicio'],
            'hora_fin' => $datos['dia_completo'] ? null : $datos['hora_fin'],
            'descripcion' => $datos['descripcion'],
            'estado' => 'aprobado', // creado por admin = ya aprobado
            'es_excepcional' => $esExcepcional,
            'es_retroactivo' => $esRetroactivo,
            'creado_por_admin_id' => $request->user()->id,
            'resuelto_por_admin_id' => $request->user()->id,
            'resuelto_en' => now(),
        ]);

        $etiqueta = $esRetroactivo ? 'RETROACTIVO' : ($esExcepcional ? 'EXCEPCIONAL' : 'NORMAL');

        Auditoria::registrar('crear_permiso_' . strtolower($etiqueta), 'permiso', $permiso->id,
            null, ['tipo' => $datos['tipo'], 'desde' => $datos['fecha_inicio']], $datos['motivo']);

        return response()->json([
            'mensaje' => "Permiso creado y aprobado (marcado como {$etiqueta}).",
        ], 201);
    }

    /**
     * Bandeja de urgencias con conteo (RF 7.4)
     */
    public function urgencias(Request $request)
    {
        $query = Urgencia::with('trabajador:id,dni,nombres,apellidos', 'marcacion:id,hora_servidor,latitud,longitud,foto_path');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('trabajador_id')) {
            $query->where('trabajador_id', $request->trabajador_id);
        }

        $urgencias = $query->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'resumen' => [
                'pendientes' => Urgencia::where('estado', 'pendiente')->count(),
                'no_justificadas' => Urgencia::where('estado', 'no_justificada')->count(),
                'mes_actual' => Urgencia::whereYear('created_at', now()->year)
                    ->whereMonth('created_at', now()->month)->count(),
            ],
            'urgencias' => $urgencias->through(fn ($u) => [
                'id' => $u->id,
                'trabajador' => $u->trabajador->nombres . ' ' . $u->trabajador->apellidos,
                'dni' => $u->trabajador->dni,
                'motivo' => ucfirst($u->motivo),
                'descripcion' => $u->descripcion,
                'fecha' => $u->created_at->format('d/m/Y h:i A'),
                'estado' => $u->estado,
                'fecha_limite' => $u->fecha_limite->format('d/m/Y'),
                'documento' => $u->documento_path ? asset('storage/' . $u->documento_path) : null,
                'foto' => $u->marcacion?->foto_path ? asset('storage/' . $u->marcacion->foto_path) : null,
            ]),
        ]);
    }

    /**
     * Conteo de urgencias por trabajador (RF 7.4)
     */
    public function conteoUrgencias(Request $request)
    {
        $anio = $request->input('anio', now()->year);
        $mes = $request->input('mes');

        $query = Urgencia::selectRaw('
                trabajador_id,
                COUNT(*) as total,
                SUM(estado = "justificada") as justificadas,
                SUM(estado = "no_justificada") as no_justificadas,
                SUM(estado = "pendiente") as pendientes
            ')
            ->whereYear('created_at', $anio)
            ->groupBy('trabajador_id');

        if ($mes) {
            $query->whereMonth('created_at', $mes);
        }

        $conteos = $query->get();
        $trabajadores = Trabajador::whereIn('id', $conteos->pluck('trabajador_id'))->get()->keyBy('id');

        return response()->json([
            'periodo' => $mes ? "{$mes}/{$anio}" : "Año {$anio}",
            'conteo' => $conteos->map(fn ($c) => [
                'trabajador' => $trabajadores[$c->trabajador_id]->nombreCompleto(),
                'dni' => $trabajadores[$c->trabajador_id]->dni,
                'total' => (int) $c->total,
                'justificadas' => (int) $c->justificadas,
                'no_justificadas' => (int) $c->no_justificadas,
                'pendientes' => (int) $c->pendientes,
            ])->values(),
        ]);
    }
}
