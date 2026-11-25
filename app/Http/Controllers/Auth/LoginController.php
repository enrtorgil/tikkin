<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Login unificado (pestañas de fichaje y administración en una sola card).
     * El POST de trabajadores (NIF + PIN) vive en WorkerLoginController.
     */
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! Auth::attempt($credentials + ['active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = $request->user();

        // Un no-admin autenticado por email va a su pantalla de fichaje
        if (! $user->isAdmin()) {
            return redirect()->route('clock.show');
        }

        // Respetar el destino previo SOLO si es del panel; nunca enviar al admin
        // a /fichar por una "intended URL" heredada de una visita anterior
        $intended = $request->session()->pull('url.intended');

        return redirect()->to(
            $intended && str_starts_with($intended, url('/panel'))
                ? $intended
                : route('panel.dashboard')
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        // Suplantando, «Cerrar sesión» devuelve la sesión al superadmin
        if (Impersonation::active()) {
            Impersonation::stop();

            return redirect()->route('panel.impersonate.index')
                ->with('status', __('app.impersonation.stopped_on_logout'));
        }

        $wasAdmin = $request->user()?->isAdmin() ?? false;

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $wasAdmin
            ? redirect()->route('login', ['tab' => 'admin'])
            : redirect()->route('login');
    }
}
