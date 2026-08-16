<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trabajador_id')->constrained('trabajadores');
            $table->enum('tipo', ['salud', 'personal', 'familiar', 'comision', 'vacaciones', 'otros']);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->time('hora_inicio')->nullable();        // null = día completo
            $table->time('hora_fin')->nullable();
            $table->boolean('dia_completo')->default(false);
            $table->text('descripcion');
            $table->string('documento_path')->nullable();   // PDF/JPG/PNG máx 5MB

            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            $table->text('motivo_rechazo')->nullable();     // obligatorio al rechazar
            $table->text('comentario_admin')->nullable();

            // Marcas especiales (RF 6.5, 6.7)
            $table->boolean('es_excepcional')->default(false);  // < 10 días, creado por admin
            $table->boolean('es_retroactivo')->default(false);  // fecha pasada, creado por admin
            $table->foreignId('creado_por_admin_id')->nullable()->constrained('users');
            $table->foreignId('resuelto_por_admin_id')->nullable()->constrained('users');
            $table->timestamp('resuelto_en')->nullable();

            $table->timestamps();
            $table->index(['trabajador_id', 'estado']);
            $table->index(['fecha_inicio', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permisos');
    }
};