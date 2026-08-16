<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
  * { font-family: DejaVu Sans, sans-serif; }
  body { font-size: 8.5px; color: #222; margin: 0; }
  .head { text-align: center; margin-bottom: 10px; }
  .head h1 { font-size: 14px; margin: 0 0 2px; text-transform: uppercase; }
  .head h2 { font-size: 11px; margin: 0 0 6px; font-weight: normal; }
  .meta { font-size: 8px; color: #555; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th { background: #1E3A5F; color: #fff; padding: 5px 3px; font-size: 7.5px; text-align: center; }
  td { border: 1px solid #ccc; padding: 4px 3px; text-align: center; }
  td.izq { text-align: left; }
  tr:nth-child(even) td { background: #F7F9FB; }
  tfoot td { background: #E8EDF3 !important; font-weight: bold; }
  .nota { margin-top: 10px; font-size: 7.5px; font-style: italic; color: #666; }
  .pie { position: fixed; bottom: 6px; left: 0; right: 0; text-align: center; font-size: 7px; color: #999; }
</style>
</head>
<body>

<div class="head">
  <h1>{{ $empresa }}</h1>
  <h2>Reporte de Asistencia</h2>
  <div class="meta">
    Período: {{ $reporte['periodo']['desde'] }} al {{ $reporte['periodo']['hasta'] }}
    &nbsp;|&nbsp; Días laborables: {{ $reporte['periodo']['dias_laborables'] }}
    <br>
    Generado: {{ $generadoEn }} &nbsp;|&nbsp; Por: {{ $generadoPor }}
  </div>
</div>

<table>
  <thead>
    <tr>
      <th>DNI</th>
      <th>Trabajador</th>
      <th>Área</th>
      <th>Días<br>lab.</th>
      <th>H.<br>ordinarias</th>
      <th>H.<br>sobretiempo</th>
      <th>H.<br>permiso</th>
      <th>Tard.</th>
      <th>Min.<br>tard.</th>
      <th>Salidas<br>tempranas</th>
      <th>Ausen-<br>cias</th>
      <th>Jorn.<br>incompl.</th>
      <th>Permi-<br>sos</th>
      <th>Urg.<br>just.</th>
      <th>Urg. sin<br>just.</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($reporte['filas'] as $f)
    <tr>
      <td>{{ $f['dni'] }}</td>
      <td class="izq">{{ $f['trabajador'] }}</td>
      <td class="izq">{{ $f['area'] ?? '-' }}</td>
      <td>{{ $f['dias_laborados'] }}</td>
      <td>{{ $f['horas_ordinarias'] }}</td>
      <td>{{ $f['horas_sobretiempo'] }}</td>
      <td>{{ $f['horas_permiso'] }}</td>
      <td>{{ $f['tardanzas'] }}</td>
      <td>{{ $f['minutos_tardanza'] }}</td>
      <td>{{ $f['salidas_tempranas'] }}</td>
      <td>{{ $f['ausencias'] }}</td>
      <td>{{ $f['jornadas_incompletas'] }}</td>
      <td>{{ $f['permisos_usados'] }}</td>
      <td>{{ $f['urgencias']['justificadas'] }}</td>
      <td>{{ $f['urgencias']['no_justificadas'] }}</td>
    </tr>
    @endforeach
  </tbody>
  <tfoot>
    <tr>
      <td colspan="3" class="izq">TOTALES ({{ $reporte['totales']['trabajadores'] }} trabajadores)</td>
      <td>{{ $reporte['totales']['dias_laborados'] }}</td>
      <td>{{ $reporte['totales']['horas_ordinarias'] }}h</td>
      <td>{{ $reporte['totales']['horas_sobretiempo'] }}h</td>
      <td>{{ $reporte['totales']['horas_permiso'] }}h</td>
      <td>{{ $reporte['totales']['tardanzas'] }}</td>
      <td>{{ $reporte['totales']['minutos_tardanza'] }}</td>
      <td>{{ $reporte['totales']['salidas_tempranas'] }}</td>
      <td>{{ $reporte['totales']['ausencias'] }}</td>
      <td colspan="4"></td>
    </tr>
  </tfoot>
</table>

<div class="nota">
  Nota: este reporte es informativo. El sistema no aplica descuentos ni sanciones automáticas;
  las decisiones sobre descuentos o medidas corresponden a RRHH.
  Horas ordinarias con tope de 8h diarias; el excedente se reporta como sobretiempo
  (Art. 25 de la Constitución y D.S. 007-2002-TR).
</div>

<div class="pie">Documento generado automáticamente — {{ $empresa }}</div>

</body>
</html>
