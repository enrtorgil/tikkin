<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una fila por evento de autenticación. `user_id` es nullable y no restringe el
 * borrado: un intento fallido con un NIF inexistente no tiene a quién apuntar, y
 * el registro debe sobrevivir al usuario igual que las incidencias de fichaje.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Lo tecleado (NIF o email). Nunca el PIN ni la contraseña.
            $table->string('identifier')->nullable();

            $table->string('event', 20);

            // A quién se ve, en los eventos de suplantación
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->index();

            $table->index(['user_id', 'created_at']);
            $table->index(['event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
    }
};
