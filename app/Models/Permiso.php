<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permiso extends Model
{
    protected $table = 'permisos';

    protected $fillable = [
        'trabajador_id', 'tipo', 'fecha_inicio', 'fecha_fin',
        'hora_inicio', 'hora_fin', 'dia_completo',
        'descripcion', 'documento_path',
        'estado', 'motivo_rechazo', 'comentario_admin',
        'es_excepcional', 'es_retroactivo',
        'creado_por_admin_id', 'resuelto_por_admin_id', 'resuelto_en',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'dia_completo' => 'boolean',
        'es_excepcional' => 'boolean',
        'es_retroactivo' => 'boolean',
        'resuelto_en' => 'datetime',
    ];

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class);
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por_admin_id');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === 'pendiente';
    }
}