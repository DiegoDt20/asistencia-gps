<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('urgencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->constrained('trabajadores');
            $table->foreignId('marcacion_id')->constrained('marcaciones'); // evento URGENCIA vinculado
            $table->enum('motivo', ['salud', 'familiar', 'personal', 'otro']);
            $table->text('descripcion');

            // Justificación posterior (RF 7.3): plazo 3-5 días
            $table->string('documento_path')->nullable();
            $table->timestamp('justificada_en')->nullable();
            $table->date('fecha_limite');                   // día urgencia + 5
            $table->enum('estado', ['pendiente', 'justificada', 'no_justificada'])->default('pendiente');

            // Control de notificaciones (día 1 y día 3)
            $table->boolean('notif_dia1_enviada')->default(false);
            $table->boolean('notif_dia3_enviada')->default(false);

            $table->timestamps();
            $table->index(['trabajador_id', 'estado']);
            $table->index('fecha_limite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('urgencias');
    }
};