<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReporteService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public function __construct(private ReporteService $servicio)
    {
    }

    /**
     * Reporte por rango libre de fechas (RF 8.1 y 8.3)
     */
    public function generar(Request $request)
    {
        $datos = $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'buscar' => ['nullable', 'string', 'max:100'],
            'trabajador_id' => ['nullable', 'exists:trabajadores,id'],
        ]);

        // Límite de seguridad: máximo 6 meses por consulta (RF 13.2)
        if (Carbon::parse($datos['desde'])->diffInMonths(Carbon::parse($datos['hasta'])) > 6) {
            return response()->json(['mensaje' => 'El rango máximo por consulta es de 6 meses.'], 422);
        }

        $reporte = $this->servicio->generar(
            $datos['desde'],
            $datos['hasta'],
            isset($datos['trabajador_id']) ? [$datos['trabajador_id']] : null,
            $datos['buscar'] ?? null
        );

        return response()->json([
            'generado_por' => $request->user()->name,
            'generado_en' => now()->format('d/m/Y h:i A'),
            ...$reporte,
        ]);
    }

    /**
     * Atajo: reporte del día
     */
    public function diario(Request $request)
    {
        $fecha = $request->input('fecha', now()->toDateString());
        return response()->json([
            'tipo' => 'Reporte diario',
            'generado_por' => $request->user()->name,
            ...$this->servicio->generar($fecha, $fecha, null, $request->input('buscar')),
        ]);
    }

    /**
     * Atajo: reporte de la semana (lunes a domingo)
     */
    public function semanal(Request $request)
    {
        $ref = Carbon::parse($request->input('fecha', now()->toDateString()));
        return response()->json([
            'tipo' => 'Reporte semanal',
            'generado_por' => $request->user()->name,
            ...$this->servicio->generar(
                $ref->copy()->startOfWeek()->toDateString(),
                $ref->copy()->endOfWeek()->toDateString(),
                null,
                $request->input('buscar')
            ),
        ]);
    }

    /**
     * Atajo: reporte del mes
     */
    public function mensual(Request $request)
    {
        $ref = Carbon::parse($request->input('fecha', now()->toDateString()));
        return response()->json([
            'tipo' => 'Reporte mensual',
            'generado_por' => $request->user()->name,
            ...$this->servicio->generar(
                $ref->copy()->startOfMonth()->toDateString(),
                $ref->copy()->endOfMonth()->toDateString(),
                null,
                $request->input('buscar')
            ),
        ]);
    }

    /**
     * Detalle día por día de UN trabajador
     */
    public function detalleTrabajador(Request $request, int $trabajadorId)
    {
        $datos = $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
        ]);

        $reporte = $this->servicio->generar($datos['desde'], $datos['hasta'], [$trabajadorId]);

        return response()->json([
            'periodo' => $reporte['periodo'],
            'trabajador' => $reporte['filas'][0] ?? null,
        ]);
    }
}
