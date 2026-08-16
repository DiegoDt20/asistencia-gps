<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marcaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->constrained('trabajadores');
            $table->enum('tipo', ['INGRESO', 'BREAK_INICIO', 'BREAK_FIN', 'SALIDA', 'URGENCIA']);
            $table->date('fecha');                          // día de la jornada (hora Lima)

            // Doble hora (RF 5.7): teléfono + servidor
            $table->timestamp('hora_telefono');
            $table->timestamp('hora_servidor');
            $table->boolean('alerta_hora')->default(false); // diferencia > 5 min

            // GPS (RF 5.6)
            $table->decimal('latitud', 10, 7);
            $table->decimal('longitud', 10, 7);
            $table->decimal('precision_gps', 6, 2);         // metros

            // Foto (RF 5.5) — solo INGRESO, SALIDA, URGENCIA
            $table->string('foto_path')->nullable();

            // Etiquetas de estado (RF 5.3, 5.4)
            $table->enum('etiqueta', [
                'NORMAL', 'TARDANZA', 'SALIDA_TEMPRANA',
                'BREAK_CORTO', 'BREAK_EXCEDIDO',
                'MANUAL', 'PENDIENTE_VALIDACION', 'TRABAJO_FERIADO'
            ])->default('NORMAL');

            // Origen y trazabilidad
            $table->boolean('es_manual')->default(false);   // marcación manual del admin (RF 5.9)
            $table->foreignId('creado_por_admin_id')->nullable()->constrained('users');
            $table->text('motivo_manual')->nullable();      // obligatorio si es_manual
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo')->nullable();

            $table->timestamps();
            $table->index(['trabajador_id', 'fecha']);
            $table->index(['fecha', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marcaciones');
    }
};