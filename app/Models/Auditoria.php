<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    protected $table = 'auditoria';

    public $timestamps = false; // solo created_at, inmutable

    protected $fillable = [
        'admin_id', 'admin_nombre', 'accion', 'entidad', 'entidad_id',
        'valor_anterior', 'valor_nuevo', 'motivo', 'ip', 'dispositivo',
    ];

    protected $casts = [
        'valor_anterior' => 'array',
        'valor_nuevo' => 'array',
        'created_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Registra una acción en auditoría (RF 10.1).
     * Uso: Auditoria::registrar('modificar_marcacion', 'marcacion', $id, $antes, $despues, $motivo);
     */
    public static function registrar(
        string $accion,
        string $entidad,
        ?int $entidadId = null,
        ?array $valorAnterior = null,
        ?array $valorNuevo = null,
        ?string $motivo = null
    ): self {
        $admin = auth()->user();

        return static::create([
            'admin_id' => $admin->id,
            'admin_nombre' => $admin->name,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'valor_anterior' => $valorAnterior,
            'valor_nuevo' => $valorNuevo,
            'motivo' => $motivo,
            'ip' => request()->ip(),
            'dispositivo' => request()->userAgent(),
        ]);
    }
}