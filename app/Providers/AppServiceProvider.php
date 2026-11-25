<?php

namespace App\Providers;

use App\Models\TimeEntryIncident;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Contador de solicitudes pendientes para el badge del menú admin
        View::composer('layouts.app', function ($view) {
            $count = 0;

            if (($user = Auth::user()) && $user->isAdmin()) {
                $count = TimeEntryIncident::where('status', TimeEntryIncident::STATUS_PENDING)->count();
            }

            $view->with('pendingIncidentsCount', $count);
        });
    }
}
