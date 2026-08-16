<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportController extends Controller
{
    public function __construct(private ReporteService $servicio)
    {
    }

    /**
     * Exportar reporte a Excel (RF 8.4)
     */
    public function excel(Request $request)
    {
        $datos = $this->validarRango($request);
        $reporte = $this->servicio->generar($datos['desde'], $datos['hasta'], null, $datos['buscar'] ?? null);

        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Reporte de Asistencia');

        $empresa = config('app.name', 'Sistema de Asistencia');

        // ---------- Encabezado (RF 8.4) ----------
        $hoja->mergeCells('A1:P1')->setCellValue('A1', strtoupper($empresa));
        $hoja->mergeCells('A2:P2')->setCellValue('A2', 'REPORTE DE ASISTENCIA');
        $hoja->mergeCells('A3:P3')->setCellValue('A3',
            "Período: {$reporte['periodo']['desde']} al {$reporte['periodo']['hasta']}  |  " .
            "Días laborables: {$reporte['periodo']['dias_laborables']}");
        $hoja->mergeCells('A4:P4')->setCellValue('A4',
            'Generado: ' . now()->format('d/m/Y h:i A') . '  |  Por: ' . $request->user()->name);

        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $hoja->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $hoja->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // ---------- Cabecera de la tabla ----------
        $cabeceras = [
            'DNI', 'Trabajador', 'Área', 'Días laborados',
            'H. ordinarias', 'H. sobretiempo', 'H. permiso',
            'Tardanzas', 'Min. tardanza', 'Salidas tempranas',
            'Ausencias', 'Jornadas incompletas', 'Breaks irregulares',
            'Permisos', 'Urg. justificadas', 'Urg. sin justificar',
        ];

        $fila = 6;
        foreach ($cabeceras as $i => $texto) {
            $hoja->setCellValue([$i + 1, $fila], $texto);
        }

        $hoja->getStyle("A{$fila}:P{$fila}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        ]);

        // ---------- Datos ----------
        $fila++;
        foreach ($reporte['filas'] as $f) {
            $valores = [
                $f['dni'], $f['trabajador'], $f['area'] ?? '-', $f['dias_laborados'],
                $f['horas_ordinarias_decimal'], $f['horas_sobretiempo_decimal'], $f['horas_permiso_decimal'],
                $f['tardanzas'], $f['minutos_tardanza'], $f['salidas_tempranas'],
                $f['ausencias'], $f['jornadas_incompletas'], $f['breaks_irregulares'],
                $f['permisos_usados'], $f['urgencias']['justificadas'], $f['urgencias']['no_justificadas'],
            ];
            foreach ($valores as $i => $v) {
                $hoja->setCellValue([$i + 1, $fila], $v);
            }
            $fila++;
        }

        // ---------- Totales ----------
        $t = $reporte['totales'];
        $hoja->setCellValue("A{$fila}", 'TOTALES');
        $hoja->mergeCells("A{$fila}:C{$fila}");
        $hoja->setCellValue("D{$fila}", $t['dias_laborados']);
        $hoja->setCellValue("E{$fila}", $t['horas_ordinarias']);
        $hoja->setCellValue("F{$fila}", $t['horas_sobretiempo']);
        $hoja->setCellValue("G{$fila}", $t['horas_permiso']);
        $hoja->setCellValue("H{$fila}", $t['tardanzas']);
        $hoja->setCellValue("I{$fila}", $t['minutos_tardanza']);
        $hoja->setCellValue("J{$fila}", $t['salidas_tempranas']);
        $hoja->setCellValue("K{$fila}", $t['ausencias']);

        $hoja->getStyle("A{$fila}:P{$fila}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8EDF3']],
        ]);

        // ---------- Formato general ----------
        $ultima = $fila;
        $hoja->getStyle("A6:P{$ultima}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B0B0B0']]],
        ]);

        foreach (range('A', 'P') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }
        $hoja->getRowDimension(6)->setRowHeight(32);
        $hoja->freezePane('C7');

        // ---------- Nota legal ----------
        $notaFila = $ultima + 2;
        $hoja->mergeCells("A{$notaFila}:P{$notaFila}");
        $hoja->setCellValue("A{$notaFila}",
            'Nota: este reporte es informativo. El sistema no aplica descuentos ni sanciones automáticas; ' .
            'las decisiones sobre descuentos corresponden a RRHH.');
        $hoja->getStyle("A{$notaFila}")->getFont()->setItalic(true)->setSize(9);

        // ---------- Descarga ----------
        $nombre = 'reporte_asistencia_' . Carbon::parse($datos['desde'])->format('Ymd')
            . '_' . Carbon::parse($datos['hasta'])->format('Ymd') . '.xlsx';

        $temp = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($libro))->save($temp);
        $libro->disconnectWorksheets();

        return response()->download($temp, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Exportar reporte a PDF (RF 8.4)
     */
    public function pdf(Request $request)
    {
        $datos = $this->validarRango($request);
        $reporte = $this->servicio->generar($datos['desde'], $datos['hasta'], null, $datos['buscar'] ?? null);

        $pdf = Pdf::loadView('reportes.asistencia', [
            'empresa' => config('app.name', 'Sistema de Asistencia'),
            'reporte' => $reporte,
            'generadoPor' => $request->user()->name,
            'generadoEn' => now()->format('d/m/Y h:i A'),
        ])->setPaper('a4', 'landscape');

        $nombre = 'reporte_asistencia_' . Carbon::parse($datos['desde'])->format('Ymd')
            . '_' . Carbon::parse($datos['hasta'])->format('Ymd') . '.pdf';

        return $pdf->download($nombre);
    }

    private function validarRango(Request $request): array
    {
        return $request->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
