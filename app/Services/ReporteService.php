<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Marcacion;
use App\Models\Permiso;
use App\Models\Trabajador;
use App\Models\Urgencia;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReporteService
{
    /**
     * Genera el reporte consolidado de un rango de fechas.
     *
     * @return array{periodo: array, filas: array, totales: array}
     */
    public function generar(string $desde, string $hasta, ?array $trabajadorIds = null, ?string $buscar = null): array
    {
        $inicio = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->endOfDay();

        // Trabajadores a incluir
        $query = Trabajador::where('estado', '!=', 'archivado');
        if ($trabajadorIds) {
            $query->whereIn('id', $trabajadorIds);
        }
        if ($buscar) {
            $query->where(function ($q) use ($buscar) {
                $q->where('dni', 'like', "%{$buscar}%")
                  ->orWhere('nombres', 'like', "%{$buscar}%")
                  ->orWhere('apellidos', 'like', "%{$buscar}%");
            });
        }
        $trabajadores = $query->orderBy('apellidos')->get();

        // Precargar datos del período (evita N+1)
        $marcaciones = Marcacion::whereIn('trabajador_id', $trabajadores->pluck('id'))
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->orderBy('hora_servidor')
            ->get()
            ->groupBy(['trabajador_id', fn ($m) => $m->fecha->toDateString()]);

        $permisos = Permiso::whereIn('trabajador_id', $trabajadores->pluck('id'))
            ->where('estado', 'aprobado')
            ->where('fecha_inicio', '<=', $fin->toDateString())
            ->where('fecha_fin', '>=', $inicio->toDateString())
            ->get()
            ->groupBy('trabajador_id');

        $urgencias = Urgencia::whereIn('trabajador_id', $trabajadores->pluck('id'))
            ->whereBetween('created_at', [$inicio, $fin])
            ->get()
            ->groupBy('trabajador_id');

        $diasLaborables = $this->diasLaborables($inicio, $fin);

        $filas = [];
        foreach ($trabajadores as $t) {
            $filas[] = $this->calcularFila(
                $t,
                $marcaciones[$t->id] ?? collect(),
                $permisos[$t->id] ?? collect(),
                $urgencias[$t->id] ?? collect(),
                $diasLaborables
            );
        }

        return [
            'periodo' => [
                'desde' => $inicio->format('d/m/Y'),
                'hasta' => $fin->format('d/m/Y'),
                'dias_laborables' => count($diasLaborables),
            ],
            'filas' => $filas,
            'totales' => $this->totales($filas),
        ];
    }

    /**
     * Calcula la fila de un trabajador (RF 8.2 y 8.5)
     */
    private function calcularFila(
        Trabajador $t,
        $marcacionesPorDia,
        $permisosTrabajador,
        $urgenciasTrabajador,
        array $diasLaborables
    ): array {
        $diasLaborados = 0;
        $minutosOrdinarios = 0;
        $minutosSobretiempo = 0;
        $tardanzas = 0;
        $minutosTardanza = 0;
        $salidasTempranas = 0;
        $ausencias = 0;
        $jornadasIncompletas = 0;
        $breaksIrregulares = 0;
        $detalleDias = [];

        $horaIngresoConfig = Configuracion::get('hora_ingreso', '08:00');
        $tolerancia = (int) Configuracion::get('tolerancia_minutos', '15');

        foreach ($diasLaborables as $dia) {
            $delDia = $marcacionesPorDia[$dia] ?? collect();

            $tienePermisoDiaCompleto = $permisosTrabajador->contains(
                fn ($p) => $p->dia_completo
                    && $dia >= $p->fecha_inicio->toDateString()
                    && $dia <= $p->fecha_fin->toDateString()
            );

            $ingreso = $delDia->firstWhere('tipo', 'INGRESO');

            // Sin ingreso: permiso o ausencia
            if (!$ingreso) {
                if ($tienePermisoDiaCompleto) {
                    $detalleDias[] = ['fecha' => $dia, 'estado' => 'PERMISO', 'horas' => 0];
                } else {
                    $ausencias++;
                    $detalleDias[] = ['fecha' => $dia, 'estado' => 'AUSENTE', 'horas' => 0];
                }
                continue;
            }

            $diasLaborados++;

            // Cierre de jornada: SALIDA o URGENCIA
            $cierre = $delDia->firstWhere('tipo', 'SALIDA') ?? $delDia->firstWhere('tipo', 'URGENCIA');

            // Duración del break
            $breakInicio = $delDia->firstWhere('tipo', 'BREAK_INICIO');
            $breakFin = $delDia->firstWhere('tipo', 'BREAK_FIN');
            $minutosBreak = 0;
            if ($breakInicio && $breakFin) {
                $minutosBreak = (int) $breakInicio->hora_servidor->diffInMinutes($breakFin->hora_servidor);
                if ($breakInicio->etiqueta === 'BREAK_CORTO' || $breakInicio->etiqueta === 'BREAK_EXCEDIDO'
                    || $breakFin->etiqueta === 'BREAK_CORTO' || $breakFin->etiqueta === 'BREAK_EXCEDIDO') {
                    $breaksIrregulares++;
                }
            }

            // Tardanza (RF 11.2)
            if ($ingreso->etiqueta === 'TARDANZA') {
                $tardanzas++;
                $limite = Carbon::parse($dia . ' ' . $horaIngresoConfig)->addMinutes($tolerancia);
		$minutosTarde = (int) max(0, $limite->diffInMinutes($ingreso->hora_servidor, false));
                // Tope: la tardanza no puede exceder la jornada (evita distorsión por marcaciones atípicas)
                $minutosTardanza += min($minutosTarde, 480);
            }

            // Sin cierre: jornada abierta, no se computan horas
            if (!$cierre) {
                $detalleDias[] = ['fecha' => $dia, 'estado' => 'SIN_SALIDA', 'horas' => 0];
                $jornadasIncompletas++;
                continue;
            }

            if ($cierre->etiqueta === 'SALIDA_TEMPRANA') {
                $salidasTempranas++;
            }

            // Horas efectivas = (salida - ingreso) - break  (RF 8.5)
            $minutosBrutos = (int) $ingreso->hora_servidor->diffInMinutes($cierre->hora_servidor);
            $minutosEfectivos = max(0, $minutosBrutos - $minutosBreak);

            $ordinarios = min($minutosEfectivos, 480);   // tope 8h = 480 min
            $extra = max($minutosEfectivos - 480, 0);

            $minutosOrdinarios += $ordinarios;
            $minutosSobretiempo += $extra;

            if ($ordinarios < 480 && !$tienePermisoDiaCompleto) {
                $jornadasIncompletas++;
            }

            $estado = $cierre->tipo === 'URGENCIA' ? 'URGENCIA'
                : ($ingreso->etiqueta === 'TARDANZA' ? 'TARDANZA' : 'PRESENTE');

            $detalleDias[] = [
                'fecha' => $dia,
                'estado' => $estado,
                'ingreso' => $ingreso->hora_servidor->format('H:i'),
                'salida' => $cierre->hora_servidor->format('H:i'),
                'break_min' => $minutosBreak,
                'horas' => round($minutosEfectivos / 60, 2),
            ];
        }

        // Horas de permiso aprobado dentro del período (RF 8.5)
        $minutosPermiso = $this->minutosPermiso($permisosTrabajador, $diasLaborables);

        return [
            'trabajador_id' => $t->id,
            'dni' => $t->dni,
            'trabajador' => $t->nombreCompleto(),
            'area' => $t->area,
            'dias_laborados' => $diasLaborados,
            'horas_ordinarias' => $this->hm($minutosOrdinarios),
            'horas_ordinarias_decimal' => round($minutosOrdinarios / 60, 2),
            'horas_sobretiempo' => $this->hm($minutosSobretiempo),
            'horas_sobretiempo_decimal' => round($minutosSobretiempo / 60, 2),
            'horas_permiso' => $this->hm($minutosPermiso),
            'horas_permiso_decimal' => round($minutosPermiso / 60, 2),
            'tardanzas' => $tardanzas,
            'minutos_tardanza' => $minutosTardanza,
            'salidas_tempranas' => $salidasTempranas,
            'ausencias' => $ausencias,
            'jornadas_incompletas' => $jornadasIncompletas,
            'breaks_irregulares' => $breaksIrregulares,
            'permisos_usados' => $permisosTrabajador->count(),
            'urgencias' => [
                'total' => $urgenciasTrabajador->count(),
                'justificadas' => $urgenciasTrabajador->where('estado', 'justificada')->count(),
                'no_justificadas' => $urgenciasTrabajador->where('estado', 'no_justificada')->count(),
                'pendientes' => $urgenciasTrabajador->where('estado', 'pendiente')->count(),
            ],
            'detalle_dias' => $detalleDias,
        ];
    }

    /**
     * Minutos cubiertos por permisos aprobados dentro de los días laborables del período
     */
    private function minutosPermiso($permisos, array $diasLaborables): int
    {
        $total = 0;

        foreach ($permisos as $p) {
            foreach ($diasLaborables as $dia) {
                if ($dia < $p->fecha_inicio->toDateString() || $dia > $p->fecha_fin->toDateString()) {
                    continue;
                }
                if ($p->dia_completo) {
                    $total += 480; // jornada de 8h
                } elseif ($p->hora_inicio && $p->hora_fin) {
                    $ini = Carbon::parse($dia . ' ' . $p->hora_inicio);
                    $fin = Carbon::parse($dia . ' ' . $p->hora_fin);
                    $total += (int) max(0, $ini->diffInMinutes($fin));
                }
            }
        }

        return $total;
    }

    /**
     * Días laborables del período (L-V, excluye feriados nacionales)
     */
    private function diasLaborables(Carbon $inicio, Carbon $fin): array
    {
        $feriados = $this->feriadosNacionales($inicio->year, $fin->year);
        $dias = [];

        foreach (CarbonPeriod::create($inicio, $fin) as $fecha) {
            if ($fecha->isWeekend()) {
                continue;
            }
            $d = $fecha->toDateString();
            if (in_array(substr($d, 5), $feriados, true)) { // compara MM-DD
                continue;
            }
            $dias[] = $d;
        }

        return $dias;
    }

    /**
     * Feriados nacionales peruanos de fecha fija (RF 11.3).
     * Los móviles (Semana Santa) y regionales los carga el admin manualmente.
     */
    private function feriadosNacionales(int $anioIni, int $anioFin): array
    {
        return [
            '01-01', // Año Nuevo
            '05-01', // Día del Trabajo
            '06-07', // Batalla de Arica y Día de la Bandera
            '06-29', // San Pedro y San Pablo
            '07-23', // Día de las Fuerzas Armadas y PNP
            '07-28', // Fiestas Patrias
            '07-29', // Fiestas Patrias
            '08-06', // Batalla de Junín
            '08-30', // Santa Rosa de Lima
            '10-08', // Combate de Angamos
            '11-01', // Todos los Santos
            '12-08', // Inmaculada Concepción
            '12-09', // Batalla de Ayacucho
            '12-25', // Navidad
        ];
    }

    /**
     * Totales del período (fila de resumen)
     */
    private function totales(array $filas): array
    {
        return [
            'trabajadores' => count($filas),
            'dias_laborados' => array_sum(array_column($filas, 'dias_laborados')),
            'horas_ordinarias' => round(array_sum(array_column($filas, 'horas_ordinarias_decimal')), 2),
            'horas_sobretiempo' => round(array_sum(array_column($filas, 'horas_sobretiempo_decimal')), 2),
            'horas_permiso' => round(array_sum(array_column($filas, 'horas_permiso_decimal')), 2),
            'tardanzas' => array_sum(array_column($filas, 'tardanzas')),
            'minutos_tardanza' => array_sum(array_column($filas, 'minutos_tardanza')),
            'ausencias' => array_sum(array_column($filas, 'ausencias')),
            'salidas_tempranas' => array_sum(array_column($filas, 'salidas_tempranas')),
        ];
    }

    /**
     * Formatea minutos como "8h 30m" (redondeo al minuto, RF 8.5)
     */
    private function hm(int $minutos): string
    {
        return intdiv($minutos, 60) . 'h ' . ($minutos % 60) . 'm';
    }
}
