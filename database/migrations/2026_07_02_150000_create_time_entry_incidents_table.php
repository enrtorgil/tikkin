<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trazabilidad legal de correcciones/eliminaciones de fichajes.
     * Una incidencia puede nacer como solicitud del trabajador (pending) y
     * ser aprobada o rechazada por un admin.
     */
    public function up(): void
    {
        Schema::create('time_entry_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('time_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('action', ['edit', 'delete', 'create']);
            $table->string('status', 10)->default('pending')->index();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('reason');
            $table->dateTime('old_clock_in')->nullable();
            $table->dateTime('old_clock_out')->nullable();
            $table->dateTime('new_clock_in')->nullable();
            $table->dateTime('new_clock_out')->nullable();
            // Superadmin real si la incidencia se registró suplantando a otro usuario.
            $table->foreignId('impersonated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entry_incidents');
    }
};
