<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkerLoginController extends Controller
{
    /**
     * Login unificado con la pestaña de fichaje (NIF + PIN) activa.
     */
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nif' => ['required', 'string', 'max:20'],
            'pin' => ['required', 'digits:4'],
        ]);

        $nif = strtoupper(trim($credentials['nif']));
        $throttleKey = 'worker-login:'.$nif.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'nif' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        // Se busca solo por NIF, y el `active` se comprueba después, para que el
        // registro de accesos pueda atribuir también los intentos de un trabajador
        // desactivado en vez de dejarlos como un NIF suelto.
        $user = User::query()->where('nif', $nif)->first();

        if (! $user?->active || ! $user->pin || ! Hash::check($credentials['pin'], $user->pin)) {
            RateLimiter::hit($throttleKey, 60);

            // Comprobar el hash a mano no dispara el evento `Failed` de Auth
            AccessLog::recordFailure($nif, $user?->id);

            throw ValidationException::withMessages([
                'nif' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user);
        $request->session()->regenerate();

        // El trabajador solo tiene el área de fichaje: respetar el destino previo
        // únicamente si es de /clock (evita mandarlo a /panel y toparse con un 403)
        $intended = $request->session()->pull('url.intended');

        return redirect()->to(
            $intended && str_starts_with($intended, url('/clock'))
                ? $intended
                : route('clock.show')
        );
    }
}
