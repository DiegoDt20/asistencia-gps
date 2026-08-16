<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Urgencia extends Model
{
    protected $table = 'urgencias';

    protected $fillable = [
        'trabajador_id', 'marcacion_id', 'motivo', 'descripcion',
        'documento_path', 'justificada_en', 'fecha_limite', 'estado',
        'notif_dia1_enviada', 'notif_dia3_enviada',
    ];

    protected $casts = [
        'justificada_en' => 'datetime',
        'fecha_limite' => 'date',
        'notif_dia1_enviada' => 'boolean',
        'notif_dia3_enviada' => 'boolean',
    ];

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function marcacion(): BelongsTo
    {
        return $this->belongsTo(Marcacion::class);
    }

    public function plazoVencido(): bool
    {
        return $this->estado === 'pendiente' && now()->toDateString() > $this->fecha_limite->toDateString();
    }
}