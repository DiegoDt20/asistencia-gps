<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users');
            $table->string('admin_nombre');                 // snapshot del nombre
            $table->string('accion', 100);                  // ej: 'modificar_marcacion'
            $table->string('entidad', 50);                  // 'trabajador', 'permiso', etc.
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->json('valor_anterior')->nullable();
            $table->json('valor_nuevo')->nullable();
            $table->text('motivo')->nullable();             // obligatorio en modificaciones
            $table->string('ip', 45)->nullable();
            $table->string('dispositivo')->nullable();
            $table->timestamp('created_at')->useCurrent();  // sin updated_at: inmutable
            $table->index(['admin_id', 'created_at']);
            $table->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};