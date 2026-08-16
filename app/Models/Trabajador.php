<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trabajador extends Model
{
    protected $table = 'trabajadores';

    protected $fillable = [
        'dni', 'nombres', 'apellidos', 'telefono', 'area',
        'fecha_ingreso', 'pin_hash', 'pin_temporal', 'estado',
        'dispositivo_fingerprint', 'dispositivo_info', 'dispositivo_registrado_en',
        'intentos_fallidos', 'bloqueado_hasta', 'sesion_token',
        'consentimiento_datos_en',
    ];

    protected $hidden = ['pin_hash', 'sesion_token'];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'pin_temporal' => 'boolean',
        'dispositivo_registrado_en' => 'datetime',
        'bloqueado_hasta' => 'datetime',
        'consentimiento_datos_en' => 'datetime',
    ];

    // Relaciones
    public function marcaciones(): HasMany
    {
        return $this->hasMany(Marcacion::class);
    }

    public function permisos(): HasMany
    {
        return $this->hasMany(Permiso::class);
    }

    public function urgencias(): HasMany
    {
        return $this->hasMany(Urgencia::class);
    }

    // Helpers
    public function nombreCompleto(): string
    {
        return "{$this->nombres} {$this->apellidos}";
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_hasta !== null && $this->bloqueado_hasta->isFuture();
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'activo';
    }

    public function marcacionesDelDia(string $fecha): HasMany
    {
        return $this->marcaciones()->where('fecha', $fecha)->orderBy('hora_servidor');
    }
}