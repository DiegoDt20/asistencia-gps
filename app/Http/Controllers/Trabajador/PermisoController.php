<?php

namespace App\Http\Controllers\Trabajador;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use App\Models\Permiso;
use App\Models\Urgencia;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PermisoController extends Controller
{
    /**
     * Solicitar permiso (RF 6.3 y 6.4): mínimo 10 días de anticipación
     */
    public function store(Request $request)
    {
        $anticipacion = (int) Configuracion::get('permiso_anticipacion', '10');
        $fechaMinima = now()->addDays($anticipacion)->toDateString();

        $datos = $request->validate([
            'tipo' => ['required', 'in:salud,personal,familiar,comision,vacaciones,otros'],
            'fecha_inicio' => ['required', 'date', 'after_or_equal:' . $fechaMinima],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'dia_completo' => ['required', 'boolean'],
            'hora_inicio' => ['nullable', 'required_if:dia_completo,false', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'required_if:dia_completo,false', 'date_format:H:i', 'after:hora_inicio'],
            'descripcion' => ['required', 'string', 'max:500'],
            'documento' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'fecha_inicio.after_or_equal' => "Los permisos deben solicitarse con al menos {$anticipacion} días de anticipación. Si es urgente, usa 'Salida de urgencia'.",
            'fecha_fin.after_or_equal' => 'La fecha fin no puede ser anterior a la fecha de inicio.',
            'documento.max' => 'El documento no puede superar los 5 MB.',
        ]);

        $trabajador = $request->attributes->get('trabajador');

        $documentoPath = null;
        if ($request->hasFile('documento')) {
            $documentoPath = $request->file('documento')->store(
                'permisos/' . now()->format('Y/m'), 'public'
            );
        }

        $permiso = Permiso::create([
            'trabajador_id' => $trabajador->id,
            'tipo' => $datos['tipo'],
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'dia_completo' => $datos['dia_completo'],
            'hora_inicio' => $datos['dia_completo'] ? null : $datos['hora_inicio'],
            'hora_fin' => $datos['dia_completo'] ? null : $datos['hora_fin'],
            'descripcion' => $datos['descripcion'],
            'documento_path' => $documentoPath,
            'estado' => 'pendiente',
        ]);

        return response()->json([
            'mensaje' => 'Solicitud enviada. El administrador la revisará.',
            'permiso_id' => $permiso->id,
        ], 201);
    }

    /**
     * Mis permisos y su estado
     */
    public function index(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');

        $permisos = $trabajador->permisos()
            ->orderByDesc('fecha_inicio')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'tipo' => ucfirst($p->tipo),
                'desde' => $p->fecha_inicio->format('d/m/Y'),
                'hasta' => $p->fecha_fin->format('d/m/Y'),
                'dia_completo' => $p->dia_completo,
                'horario' => $p->dia_completo ? 'Día completo' : "{$p->hora_inicio} - {$p->hora_fin}",
                'estado' => $p->estado,
                'motivo_rechazo' => $p->motivo_rechazo,
                'excepcional' => $p->es_excepcional,
            ]);

        return response()->json(['permisos' => $permisos]);
    }

    /**
     * Mis urgencias pendientes de justificar (RF 7.3)
     */
    public function misUrgencias(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');

        $urgencias = $trabajador->urgencias()
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'motivo' => ucfirst($u->motivo),
                'fecha' => $u->created_at->format('d/m/Y'),
                'estado' => $u->estado,
                'fecha_limite' => $u->fecha_limite->format('d/m/Y'),
                'dias_restantes' => max(0, (int) now()->startOfDay()->diffInDays($u->fecha_limite, false)),
                'tiene_documento' => $u->documento_path !== null,
            ]);

        return response()->json(['urgencias' => $urgencias]);
    }

    /**
     * Subir documento de justificación de una urgencia (RF 7.3)
     */
    public function justificarUrgencia(Request $request, Urgencia $urgencia)
    {
        $trabajador = $request->attributes->get('trabajador');

        // Solo puede justificar SUS propias urgencias
        if ($urgencia->trabajador_id !== $trabajador->id) {
            return response()->json(['mensaje' => 'No autorizado.'], 403);
        }

        if ($urgencia->estado === 'justificada') {
            return response()->json(['mensaje' => 'Esta urgencia ya fue justificada.'], 422);
        }

        $request->validate([
            'documento' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = $request->file('documento')->store('urgencias/' . now()->format('Y/m'), 'public');

        $urgencia->update([
            'documento_path' => $path,
            'justificada_en' => now(),
            'estado' => 'justificada',
        ]);

        return response()->json(['mensaje' => 'Documento subido. Urgencia justificada.']);
    }
}
