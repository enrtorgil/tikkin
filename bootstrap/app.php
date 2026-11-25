<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin'  => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->appendToGroup('web', SetLocale::class);

        // Invitados al login unificado: con la pestaña de admin activa si venían del panel
        $middleware->redirectGuestsTo(
            fn(Request $request) => $request->is('panel*')
                ? route('login', ['tab' => 'admin'])
                : route('login'),
        );

        // Usuarios autenticados en rutas de invitado: cada rol a su pantalla
        $middleware->redirectUsersTo(
            fn(Request $request) => $request->user()?->isAdmin()
                ? route('panel.dashboard')
                : route('clock.show'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*'),
        );

        // CSRF caducado (página abierta demasiado tiempo): en vez del 419,
        // se vuelve al formulario con un aviso para reintentar
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 419 && ! $request->expectsJson()) {
                return redirect()->back()
                    ->withInput($request->except('password', 'pin', '_token'))
                    ->withErrors(['session' => __('app.auth.session_expired')]);
            }

            return $response;
        });
    })->create();
