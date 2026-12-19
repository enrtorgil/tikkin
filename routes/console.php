<?php

use Illuminate\Support\Facades\Schedule;

// Cierre automático de turnos abiertos (solo actúa si los toggles están activos).
// Requiere el cron del sistema: * * * * * php artisan schedule:run
Schedule::command('entries:auto-close')->everyMinute();

if (config('app.demo')) {
    Schedule::command('demo:reset')->dailyAt('03:30');
    Schedule::command('demo:tick')->everyFiveMinutes();
}
