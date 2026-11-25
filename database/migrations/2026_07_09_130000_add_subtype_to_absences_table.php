<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Subtipo de la ausencia: precisa el origen de las vacaciones (personal |
     * company) y de los festivos (regional | national). Los demás tipos no lo usan.
     * Sirve para colorear el calendario anual de vacaciones por trabajador.
     */
    public function up(): void
    {
        Schema::table('absences', function (Blueprint $table) {
            $table->string('subtype', 20)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('absences', function (Blueprint $table) {
            $table->dropColumn('subtype');
        });
    }
};
