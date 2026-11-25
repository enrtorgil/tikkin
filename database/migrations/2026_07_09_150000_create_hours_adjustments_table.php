<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Libro de ajustes de la bolsa de horas: solo lo que el admin liquida A MANO (horas
 * pagadas o correcciones). Cada entrada suma/resta al saldo, con motivo y rastro.
 *
 * Las libranzas (compensar con días u horas libres) NO están aquí: son ausencias de
 * subtipo «compensación» y su gasto se DERIVA de ellas con el mismo cálculo que excusa
 * el objetivo, para que no puedan descuadrar. Ver WorkerReport::$compensationHours.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hours_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('hours', 6, 2)->comment('horas +/- que ajustan el saldo');
            $table->string('kind')->comment('paid | manual');
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hours_adjustments');
    }
};
