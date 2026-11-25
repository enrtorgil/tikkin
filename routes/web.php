<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\WorkerLoginController;
use App\Http\Controllers\ClockController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\Panel\AbsenceController;
use App\Http\Controllers\Panel\AccessLogController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\IncidentController;
use App\Http\Controllers\Panel\MapController;
use App\Http\Controllers\Panel\NavOrderController;
use App\Http\Controllers\Panel\ProfileController;
use App\Http\Controllers\Panel\ReportController;
use App\Http\Controllers\Panel\SettingsController;
use App\Http\Controllers\Panel\TimeEntryController;
use App\Http\Controllers\Panel\UserController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/language/{locale}', function (Request $request, string $locale) {
    abort_unless(SetLocale::supports($locale), 404);
    $request->session()->put('locale', $locale);

    return back();
})->name('locale.switch');

Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('worker.login');
    }

    return $user->isAdmin()
        ? redirect()->route('panel.dashboard')
        : redirect()->route('clock.show');
});

Route::middleware('guest')->group(function () {
    // Admin: email + password
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    // Trabajador: NIF + PIN
    Route::get('/worker-login', [WorkerLoginController::class, 'show'])->name('worker.login');
    Route::post('/worker-login', [WorkerLoginController::class, 'login'])->name('worker.login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Volver a la cuenta real. Fuera del grupo 'admin': el suplantado puede ser un
    // trabajador, que no tiene acceso al panel.
    Route::delete('/impersonate', [ImpersonationController::class, 'stop'])->name('impersonate.stop');

    // Pantalla de fichaje (mobile-first) e historial propio
    Route::get('/clock', [ClockController::class, 'show'])->name('clock.show');
    Route::get('/clock/history', [ClockController::class, 'history'])->name('clock.history');
    Route::post('/clock', [ClockController::class, 'toggle'])
        ->middleware('throttle:12,1')
        ->name('clock.toggle');

    Route::get('/clock/incidents', [ClockController::class, 'incidents'])->name('clock.incidents');
    Route::get('/clock/calendar', [ClockController::class, 'calendar'])->name('clock.calendar');

    // Solicitud de corrección de un fichaje propio (incidencia pendiente)
    Route::post('/clock/change-requests', [ClockController::class, 'requestChange'])
        ->middleware('throttle:6,1')
        ->name('clock.request');

    // Solicitud de alta de un fichaje olvidado (incidencia pendiente de tipo 'create')
    Route::post('/clock/new-entry', [ClockController::class, 'requestCreate'])
        ->middleware('throttle:6,1')
        ->name('clock.request-create');
});

Route::middleware(['auth', 'active', 'admin'])->prefix('panel')->name('panel.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Perfil propio del usuario autenticado
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Orden del menú lateral, personal de cada admin
    Route::put('/nav-order', [NavOrderController::class, 'update'])->name('nav-order.update');
    Route::delete('/nav-order', [NavOrderController::class, 'destroy'])->name('nav-order.destroy');

    // Ver la app como otro usuario (solo superadmin)
    Route::get('/impersonate', [ImpersonationController::class, 'index'])->name('impersonate.index');
    Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');

    // Gestión de usuarios
    Route::get('/users/data', [UserController::class, 'data'])->name('users.data');
    Route::get('/users/{user}/balance', [UserController::class, 'balance'])->name('users.balance');
    Route::post('/users/{user}/adjustments', [UserController::class, 'storeAdjustment'])->name('users.adjustments.store');
    Route::post('/users/{user}/compensations', [UserController::class, 'storeCompensation'])->name('users.compensations.store');
    Route::delete('/users/{user}/adjustments/{adjustment}', [UserController::class, 'destroyAdjustment'])->name('users.adjustments.destroy');
    Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])->name('users.toggleActive');
    Route::resource('/users', UserController::class)->names('users')->except(['show', 'destroy']);

    // Ausencias (vacaciones, festivos, permisos, bajas): reducen el objetivo de horas
    Route::get('/absences/data', [AbsenceController::class, 'data'])->name('absences.data');
    Route::get('/absences/calendar', [AbsenceController::class, 'calendarPdf'])->name('absences.calendar');
    Route::resource('/absences', AbsenceController::class)->names('absences')->except(['show']);

    // Histórico y corrección de fichajes (toda edición/borrado genera incidencia)
    Route::get('/entries/data', [TimeEntryController::class, 'data'])->name('entries.data');
    Route::get('/entries', [TimeEntryController::class, 'index'])->name('entries.index');
    Route::put('/entries/{entry}', [TimeEntryController::class, 'update'])->name('entries.update');
    Route::delete('/entries/{entry}', [TimeEntryController::class, 'destroy'])->name('entries.destroy');

    // Mapa de fichajes geolocalizados (entradas y salidas sobre el mapa)
    Route::get('/map', [MapController::class, 'index'])->name('map.index');
    Route::get('/map/data', [MapController::class, 'data'])->name('map.data');
    Route::get('/map/workers/{user}', [MapController::class, 'worker'])->name('map.worker');

    // Registro de incidencias (las solicitudes pendientes se aprueban o rechazan)
    Route::get('/incidents/data', [IncidentController::class, 'data'])->name('incidents.data');
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::patch('/incidents/{incident}/approve', [IncidentController::class, 'approve'])->name('incidents.approve');
    Route::patch('/incidents/{incident}/reject', [IncidentController::class, 'reject'])->name('incidents.reject');

    // Informes (previsualización + PDF por trabajador + ZIP colectivo)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/zip', [ReportController::class, 'zip'])->name('reports.zip');
    Route::get('/reports/{user}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    // Configuración (ficha de empresa + feature toggles)
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Registro de accesos (solo superadmin, comprobado en el controlador)
    Route::get('/access-logs', [AccessLogController::class, 'index'])->name('access-logs.index');
    Route::get('/access-logs/data', [AccessLogController::class, 'data'])->name('access-logs.data');
});
