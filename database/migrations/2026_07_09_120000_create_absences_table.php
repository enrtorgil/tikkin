<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ausencias: días que un trabajador NO debe trabajar (vacaciones, permiso,
     * baja) o que no trabaja nadie (festivo, con user_id nulo). Las justificadas
     * reducen el objetivo de horas del período para que el saldo sea honesto.
     */
    public function up(): void
    {
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            // null = aplica a TODA la empresa (festivos)
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20); // vacation | holiday | leave | sick | unjustified
            $table->date('start_date');
            $table->date('end_date');
            // Ausencia parcial (por horas) dentro de cada día; null = todo el día
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
