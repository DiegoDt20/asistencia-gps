<?php

namespace App\Http\Controllers\Trabajador;

use App\Http\Controllers\Controller;
use App\Models\Marcacion;
use App\Models\Urgencia;
use App\Services\MarcacionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MarcacionController extends Controller
{
    public function __construct(private MarcacionService $servicio)
    {
    }

    /**
     * Registrar una marcación (INGRESO, BREAK_INICIO, BREAK_FIN, SALIDA)
     */
    public function marcar(Request $request)
    {
        $request->validate([
            'tipo' => ['required', 'in:INGRESO,BREAK_INICIO,BREAK_FIN,SALIDA'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'precision_gps' => ['required', 'numeric', 'min:0'],
            'hora_telefono' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
        ]);

        $trabajador = $request->attributes->get('trabajador');
        $tipo = $request->tipo;

        // Foto obligatoria en INGRESO y SALIDA (RF 5.5)
        if (Marcacion::requiereFoto($tipo) && !$request->hasFile('foto')) {
            return response()->json(['mensaje' => 'La foto es obligatoria para esta marcación.'], 422);
        }

        // Reglas duras (RF 5.4)
        $error = $this->servicio->validarReglasDuras($trabajador, $tipo, (float) $request->precision_gps);

        if ($error === 'JORNADA_PENDIENTE') {
            return response()->json([
                'mensaje' => 'Tu jornada anterior quedó sin salida. Justifícala para continuar.',
                'requiere_justificacion' => true,
            ], 409);
        }

        if ($error !== null) {
            return response()->json(['mensaje' => $error], 422);
        }

        // Diferencia hora teléfono vs servidor (RF 5.7)
        $horaTelefono = Carbon::parse($request->hora_telefono);
        $horaServidor = now();
        $alertaHora = abs($horaServidor->diffInMinutes($horaTelefono)) > 5;

        // Etiqueta según reglas blandas
        $etiqueta = $this->servicio->calcularEtiqueta($trabajador, $tipo);

        // Guardar foto (WebP 800x600, RF 5.5)
        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $this->guardarFoto($request->file('foto'), $trabajador->id, $tipo);
        }

        $marcacion = Marcacion::create([
            'trabajador_id' => $trabajador->id,
            'tipo' => $tipo,
            'fecha' => $horaServidor->toDateString(),
            'hora_telefono' => $horaTelefono,
            'hora_servidor' => $horaServidor,
            'alerta_hora' => $alertaHora,
            'latitud' => $request->latitud,
            'longitud' => $request->longitud,
            'precision_gps' => $request->precision_gps,
            'foto_path' => $fotoPath,
            'etiqueta' => $etiqueta,
            'ip' => $request->ip(),
            'dispositivo' => $request->userAgent(),
        ]);

        $mensajes = [
            'NORMAL' => '¡Marcación registrada!',
            'TARDANZA' => 'Marcación registrada con tardanza.',
            'SALIDA_TEMPRANA' => 'Salida registrada antes del horario.',
            'BREAK_CORTO' => 'Break finalizado (menor a lo establecido).',
            'BREAK_EXCEDIDO' => 'Break finalizado (excedió lo establecido).',
        ];

        return response()->json([
            'mensaje' => $mensajes[$etiqueta] ?? '¡Marcación registrada!',
            'marcacion' => [
                'tipo' => $marcacion->tipo,
                'hora' => $marcacion->hora_servidor->format('h:i A'),
                'etiqueta' => $marcacion->etiqueta,
            ],
        ], 201);
    }

    /**
     * Registrar salida de urgencia (RF 7.2)
     */
    public function urgencia(Request $request)
    {
        $request->validate([
            'motivo' => ['required', 'in:salud,familiar,personal,otro'],
            'descripcion' => ['required', 'string', 'max:500'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'precision_gps' => ['required', 'numeric', 'min:0'],
            'hora_telefono' => ['required', 'date'],
            'foto' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:8192'],
        ], [
            'foto.required' => 'La foto es obligatoria para registrar una urgencia.',
        ]);

        $trabajador = $request->attributes->get('trabajador');

        $error = $this->servicio->validarReglasDuras($trabajador, 'URGENCIA', (float) $request->precision_gps);
        if ($error !== null && $error !== 'JORNADA_PENDIENTE') {
            return response()->json(['mensaje' => $error], 422);
        }

        $plazoDias = (int) \App\Models\Configuracion::get('urgencia_plazo_dias', '5');

        $resultado = DB::transaction(function () use ($request, $trabajador, $plazoDias) {
            $horaServidor = now();

            $marcacion = Marcacion::create([
                'trabajador_id' => $trabajador->id,
                'tipo' => 'URGENCIA',
                'fecha' => $horaServidor->toDateString(),
                'hora_telefono' => Carbon::parse($request->hora_telefono),
                'hora_servidor' => $horaServidor,
                'alerta_hora' => abs($horaServidor->diffInMinutes(Carbon::parse($request->hora_telefono))) > 5,
                'latitud' => $request->latitud,
                'longitud' => $request->longitud,
                'precision_gps' => $request->precision_gps,
                'foto_path' => $this->guardarFoto($request->file('foto'), $trabajador->id, 'URGENCIA'),
                'etiqueta' => 'NORMAL',
                'ip' => $request->ip(),
                'dispositivo' => $request->userAgent(),
            ]);

            $urgencia = Urgencia::create([
                'trabajador_id' => $trabajador->id,
                'marcacion_id' => $marcacion->id,
                'motivo' => $request->motivo,
                'descripcion' => $request->descripcion,
                'fecha_limite' => $horaServidor->copy()->addDays($plazoDias)->toDateString(),
            ]);

            return $urgencia;
        });

        return response()->json([
            'mensaje' => 'Urgencia registrada. Tu jornada quedó cerrada. Tienes hasta el ' .
                Carbon::parse($resultado->fecha_limite)->format('d/m/Y') .
                ' para subir tu documento de respaldo.',
        ], 201);
    }

    /**
     * Estado del día: qué botones mostrar en la app
     */
    public function estadoHoy(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');
        $marcaciones = $trabajador->marcacionesDelDia(now()->toDateString())->get();

        return response()->json([
            'fecha' => now()->format('d/m/Y'),
            'jornada_pendiente' => $this->servicio->tieneJornadaAnteriorSinSalida($trabajador),
            'marcaciones' => $marcaciones->map(fn ($m) => [
                'tipo' => $m->tipo,
                'hora' => $m->hora_servidor->format('h:i A'),
                'etiqueta' => $m->etiqueta,
            ]),
            'puede' => [
                'ingreso' => !$marcaciones->contains('tipo', 'INGRESO'),
                'break_inicio' => $marcaciones->contains('tipo', 'INGRESO')
                    && !$marcaciones->contains('tipo', 'BREAK_INICIO')
                    && !$marcaciones->contains('tipo', 'SALIDA')
                    && !$marcaciones->contains('tipo', 'URGENCIA'),
                'break_fin' => $marcaciones->contains('tipo', 'BREAK_INICIO')
                    && !$marcaciones->contains('tipo', 'BREAK_FIN'),
                'salida' => $marcaciones->contains('tipo', 'INGRESO')
                    && !$marcaciones->contains('tipo', 'SALIDA')
                    && !$marcaciones->contains('tipo', 'URGENCIA'),
            ],
        ]);
    }

    /**
     * Historial del trabajador (últimos 30 días)
     */
    public function historial(Request $request)
    {
        $trabajador = $request->attributes->get('trabajador');

        $marcaciones = $trabajador->marcaciones()
            ->where('fecha', '>=', now()->subDays(30)->toDateString())
            ->orderByDesc('fecha')
            ->orderBy('hora_servidor')
            ->get()
            ->groupBy(fn ($m) => $m->fecha->format('d/m/Y'));

        return response()->json(['historial' => $marcaciones->map(fn ($dia) => $dia->map(fn ($m) => [
            'tipo' => $m->tipo,
            'hora' => $m->hora_servidor->format('h:i A'),
            'etiqueta' => $m->etiqueta,
        ]))]);
    }

    /**
     * Convierte y guarda la foto en WebP 800x600 (RF 5.5) usando GD nativo.
     */
    private function guardarFoto($archivo, int $trabajadorId, string $tipo): string
    {
        $origen = imagecreatefromstring(file_get_contents($archivo->getRealPath()));
        if ($origen === false) {
            abort(422, 'La foto no es una imagen válida.');
        }

        $anchoOrig = imagesx($origen);
        $altoOrig = imagesy($origen);

        // Recorte tipo "cover" a proporción 4:3 (800x600) desde el centro
        $ratioDestino = 800 / 600;
        $ratioOrigen = $anchoOrig / $altoOrig;

        if ($ratioOrigen > $ratioDestino) {
            $altoRecorte = $altoOrig;
            $anchoRecorte = (int) round($altoOrig * $ratioDestino);
            $x = (int) (($anchoOrig - $anchoRecorte) / 2);
            $y = 0;
        } else {
            $anchoRecorte = $anchoOrig;
            $altoRecorte = (int) round($anchoOrig / $ratioDestino);
            $x = 0;
            $y = (int) (($altoOrig - $altoRecorte) / 2);
        }

        $destino = imagecreatetruecolor(800, 600);
        imagecopyresampled($destino, $origen, 0, 0, $x, $y, 800, 600, $anchoRecorte, $altoRecorte);

        ob_start();
        imagewebp($destino, null, 75);
        $webp = ob_get_clean();

        imagedestroy($origen);
        imagedestroy($destino);

        $nombre = sprintf(
            'marcaciones/%s/%d_%s_%s.webp',
            now()->format('Y/m'),
            $trabajadorId,
            $tipo,
            now()->format('Ymd_His')
        );

        Storage::disk('public')->put($nombre, $webp);

        return $nombre;
    }
}
