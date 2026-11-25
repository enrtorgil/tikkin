<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('clock_in');
            $table->dateTime('clock_out')->nullable();
            // Motivo de cierre del segmento: 'shift' = fin de jornada, 'break' = pausa
            // (el trabajador reanudará). null = turno abierto o sin declarar.
            $table->enum('end_reason', ['shift', 'break'])->nullable();
            $table->boolean('closed_automatically')->default(false);
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            // Posición al fichar: la entrada y la salida se registran por separado,
            // porque son dos momentos y dos sitios distintos.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('clock_out_latitude', 10, 7)->nullable();
            $table->decimal('clock_out_longitude', 10, 7)->nullable();

            // Superadmin real cuando el fichaje nace de una suplantación: el registro
            // lleva el nombre del trabajador, pero no lo hizo él.
            $table->foreignId('impersonated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('clock_in');
            $table->index(['user_id', 'clock_in']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
