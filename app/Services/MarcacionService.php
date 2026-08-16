<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Marcacion;
use App\Models\Trabajador;
use Carbon\Carbon;

class MarcacionService
{
    /**
     * Valida las reglas duras (RF 5.4). Devuelve null si todo OK,
     * o el mensaje de error si la marcación debe bloquearse.
     */
    public function validarReglasDuras(Trabajador $trabajador, string $tipo, float $precisionGps): ?string
    {
        // Regla 2: precisión GPS
        $precisionMax = (float) Configuracion::get('gps_precision_max', '100');
        if ($precisionGps > $precisionMax) {
            return "Precisión GPS insuficiente ({$precisionGps}m). Muévete a un lugar con mejor señal.";
        }

        $hoy = now()->toDateString();
        $marcacionesHoy = $trabajador->marcacionesDelDia($hoy)->get();

        $tieneIngreso = $marcacionesHoy->contains('tipo', 'INGRESO');
        $tieneBreakInicio = $marcacionesHoy->contains('tipo', 'BREAK_INICIO');
        $tieneBreakFin = $marcacionesHoy->contains('tipo', 'BREAK_FIN');
        $tieneSalida = $marcacionesHoy->contains('tipo', 'SALIDA');
        $tieneUrgencia = $marcacionesHoy->contains('tipo', 'URGENCIA');

        // Jornada ya cerrada
        if ($tieneSalida || $tieneUrgencia) {
            return 'Tu jornada de hoy ya está cerrada.';
        }

        switch ($tipo) {
            case 'INGRESO':
                // Regla 6: no dos ingresos el mismo día
                if ($tieneIngreso) {
                    return 'Ya marcaste tu ingreso hoy.';
                }
                // Contingencia RF 5.8: jornada anterior sin salida
                if ($this->tieneJornadaAnteriorSinSalida($trabajador)) {
                    return 'JORNADA_PENDIENTE'; // código especial, el controlador lo maneja
                }
                break;

            case 'BREAK_INICIO':
                // Regla 3: requiere INGRESO previo
                if (!$tieneIngreso) {
                    return 'Debes marcar tu ingreso antes de iniciar el break.';
                }
                // Regla 7: solo un break por día
                if ($tieneBreakInicio) {
                    return 'Ya usaste tu break de hoy.';
                }
                // Ventana horaria del break (RF 5.3)
                $ventanaInicio = Configuracion::get('break_ventana_inicio', '12:00');
                $ventanaFin = Configuracion::get('break_ventana_fin', '14:15');
                $ahora = now()->format('H:i');
                if ($ahora < $ventanaInicio || $ahora > $ventanaFin) {
                    return "El break solo puede iniciarse entre {$ventanaInicio} y {$ventanaFin}.";
                }
                break;

            case 'BREAK_FIN':
                // Regla 4: requiere BREAK_INICIO previo
                if (!$tieneBreakInicio) {
                    return 'No has iniciado un break.';
                }
                if ($tieneBreakFin) {
                    return 'Ya finalizaste tu break de hoy.';
                }
                break;

            case 'SALIDA':
            case 'URGENCIA':
                // Regla 5: requiere INGRESO previo
                if (!$tieneIngreso) {
                    return 'Debes marcar tu ingreso primero.';
                }
                // Si hay break abierto, debe cerrarlo antes de salir
                if ($tieneBreakInicio && !$tieneBreakFin) {
                    return 'Tienes un break abierto. Finalízalo antes de marcar salida.';
                }
                break;
        }

        return null; // todo OK
    }

    /**
     * Calcula la etiqueta según reglas blandas (RF 5.3, 5.4).
     */
    public function calcularEtiqueta(Trabajador $trabajador, string $tipo): string
    {
        $ahora = now();
        $tolerancia = (int) Configuracion::get('tolerancia_minutos', '15');

        switch ($tipo) {
            case 'INGRESO':
                $horaIngreso = Configuracion::get('hora_ingreso', '08:00');
                $limite = Carbon::parse(now()->toDateString() . ' ' . $horaIngreso)
                    ->addMinutes($tolerancia);
                if ($ahora->greaterThan($limite)) {
                    return 'TARDANZA';
                }
                break;

            case 'SALIDA':
                $horaSalida = Configuracion::get('hora_salida', '17:00');
                $limite = Carbon::parse(now()->toDateString() . ' ' . $horaSalida)
                    ->subMinutes($tolerancia);
                if ($ahora->lessThan($limite)) {
                    return 'SALIDA_TEMPRANA';
                }
                break;

            case 'BREAK_FIN':
                // Duración del break (RF 5.3)
                $breakInicio = $trabajador->marcacionesDelDia(now()->toDateString())
                    ->where('tipo', 'BREAK_INICIO')->first();
                if ($breakInicio) {
                    $duracion = $breakInicio->hora_servidor->diffInMinutes($ahora);
                    $min = (int) Configuracion::get('break_min_minutos', '45');
                    $max = (int) Configuracion::get('break_max_minutos', '50');
                    if ($duracion < $min) return 'BREAK_CORTO';
                    if ($duracion > $max) return 'BREAK_EXCEDIDO';
                }
                break;
        }

        return 'NORMAL';
    }

    /**
     * Contingencia RF 5.8: ¿hay una jornada laborable anterior con INGRESO
     * pero sin SALIDA ni URGENCIA?
     */
    public function tieneJornadaAnteriorSinSalida(Trabajador $trabajador): bool
    {
        $ultimoIngreso = $trabajador->marcaciones()
            ->where('tipo', 'INGRESO')
            ->where('fecha', '<', now()->toDateString())
            ->orderByDesc('fecha')
            ->first();

        if (!$ultimoIngreso) {
            return false;
        }

        $cierre = $trabajador->marcaciones()
            ->whereIn('tipo', ['SALIDA', 'URGENCIA'])
            ->where('fecha', $ultimoIngreso->fecha->toDateString())
            ->exists();

        // También cuenta si ya hay una salida pendiente de validación ese día
        $pendiente = $trabajador->marcaciones()
            ->where('tipo', 'SALIDA')
            ->where('fecha', $ultimoIngreso->fecha->toDateString())
            ->where('etiqueta', 'PENDIENTE_VALIDACION')
            ->exists();

        return !$cierre && !$pendiente;
    }
}
