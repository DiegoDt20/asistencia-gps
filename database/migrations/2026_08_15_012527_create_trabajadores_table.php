<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trabajadores', function (Blueprint $table) {
            $table->id();
            $table->string('dni', 8)->unique();           // 8 dígitos, único
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('telefono', 15)->nullable();
            $table->string('area', 100)->nullable();       // área o cargo
            $table->date('fecha_ingreso');
            $table->string('pin_hash');                    // bcrypt, nunca texto plano
            $table->boolean('pin_temporal')->default(true); // fuerza cambio en 1er login
            $table->enum('estado', ['activo', 'suspendido', 'archivado'])->default('activo');

            // Detección de dispositivo (RF 3.4)
            $table->string('dispositivo_fingerprint')->nullable();
            $table->string('dispositivo_info')->nullable();     // SO + navegador
            $table->timestamp('dispositivo_registrado_en')->nullable();

            // Bloqueo por intentos fallidos (RF 3.2)
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_hasta')->nullable();

            // Sesión única (RF 3.1)
            $table->string('sesion_token')->nullable();

            // Consentimiento Ley 29733 (RF 14.1)
            $table->timestamp('consentimiento_datos_en')->nullable();

            $table->timestamps();
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trabajadores');
    }
};