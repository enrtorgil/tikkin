<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('email');
            $table->string('nif', 20)->nullable()->unique()->after('avatar_path');
            $table->string('pin')->nullable()->after('nif');
            $table->decimal('contract_hours', 5, 2)->nullable()->after('active');
            $table->enum('contract_period', ['day', 'week', 'month'])->nullable()->after('contract_hours');

            // Patrón de trabajo. Cuántos días trabaja a la semana no se deduce del
            // contrato (40 h son 5 jornadas de 8 h o 4 de 10) y decide cuánto descuenta
            // del objetivo un día de ausencia. Ver User::effectiveWorkingDays():
            //   - Fijo:     working_days = ['tuesday', ...] → esos días devengan objetivo.
            //   - Rotativo: working_days null + working_days_per_week = N → el objetivo
            //               se reparte entre los 7 días y una ausencia vale contrato/N.
            //   - Ambos null: hereda el patrón genérico de la empresa (por defecto L–V).
            $table->json('working_days')->nullable()->after('contract_period')
                ->comment('días fijos que trabaja; null = rotativo o valor por defecto');
            $table->unsignedTinyInteger('working_days_per_week')->nullable()->after('working_days')
                ->comment('días a la semana si el patrón es rotativo');

            $table->time('auto_close_time')->nullable()->after('working_days_per_week');
            $table->unsignedInteger('max_shift_duration')->nullable()->comment('minutos')->after('auto_close_time');

            // Bolsa de horas: saldo inicial (h, +/-) a una fecha de corte. La bolsa
            // acumulada = balance_opening + (trabajado - objetivo) desde balance_since.
            $table->decimal('balance_opening', 6, 2)->nullable()->default(0)->after('max_shift_duration');
            $table->date('balance_since')->nullable()->after('balance_opening');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nif']);
            $table->dropColumn([
                'avatar_path',
                'nif',
                'pin',
                'contract_hours',
                'contract_period',
                'working_days',
                'working_days_per_week',
                'auto_close_time',
                'max_shift_duration',
                'balance_opening',
                'balance_since',
            ]);
        });
    }
};
