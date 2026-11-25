<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orden del menú lateral de cada admin. Va en `users` y no en `settings` porque
     * es preferencia personal, no configuración de empresa. Null = orden por defecto.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('nav_order')->nullable()->after('working_days_per_week');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nav_order');
        });
    }
};
