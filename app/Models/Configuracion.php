<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $fillable = ['clave', 'valor', 'descripcion'];

    /**
     * Obtiene un valor de configuración (con caché de 10 min para no
     * golpear la BD en cada marcación).
     */
    public static function get(string $clave, ?string $default = null): ?string
    {
        return Cache::remember("config.{$clave}", 600, function () use ($clave, $default) {
            return static::where('clave', $clave)->value('valor') ?? $default;
        });
    }

    /**
     * Actualiza un valor y limpia su caché.
     */
    public static function set(string $clave, string $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        Cache::forget("config.{$clave}");
    }
}