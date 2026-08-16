<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Marcacion extends Model
{
    protected $table = 'marcaciones';

    protected $fillable = [
        'trabajador_id', 'tipo', 'fecha',
        'hora_telefono', 'hora_servidor', 'alerta_hora',
        'latitud', 'longitud', 'precision_gps',
        'foto_path', 'etiqueta',
        'es_manual', 'creado_por_admin_id', 'motivo_manual',
        'ip', 'dispositivo',
    ];

    protected $casts = [
        'fecha' => 'date',
        'hora_telefono' => 'datetime',
        'hora_servidor' => 'datetime',
        'alerta_hora' => 'boolean',
        'latitud' => 'decimal:7',
        'longitud' => 'decimal:7',
        'precision_gps' => 'decimal:2',
        'es_manual' => 'boolean',
    ];

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_admin_id');
    }

    // Tipos que requieren foto (RF 5.5)
    public static function requiereFoto(string $tipo): bool
    {
        return in_array($tipo, ['INGRESO', 'SALIDA', 'URGENCIA']);
    }
}