<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->string('valor');
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        // Valores por defecto según RF-001 sección 5.2 y 5.3
        DB::table('configuraciones')->insert([
            ['clave' => 'hora_ingreso',        'valor' => '08:00', 'descripcion' => 'Hora de ingreso'],
            ['clave' => 'hora_salida',         'valor' => '17:00', 'descripcion' => 'Hora de salida'],
            ['clave' => 'tolerancia_minutos',  'valor' => '15',    'descripcion' => 'Tolerancia ingreso/salida (min)'],
            ['clave' => 'break_ventana_inicio','valor' => '12:00', 'descripcion' => 'Inicio ventana de break'],
            ['clave' => 'break_ventana_fin',   'valor' => '14:15', 'descripcion' => 'Última hora para iniciar break'],
            ['clave' => 'break_min_minutos',   'valor' => '45',    'descripcion' => 'Duración mínima break (min)'],
            ['clave' => 'break_max_minutos',   'valor' => '50',    'descripcion' => 'Duración máxima break (min)'],
            ['clave' => 'gps_precision_max',   'valor' => '100',   'descripcion' => 'Precisión GPS máxima (metros)'],
            ['clave' => 'urgencia_plazo_dias', 'valor' => '5',     'descripcion' => 'Plazo para justificar urgencia (días)'],
            ['clave' => 'permiso_anticipacion','valor' => '10',    'descripcion' => 'Días mínimos de anticipación de permisos'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones');
    }
};