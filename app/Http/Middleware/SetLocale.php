<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** Idiomas del selector, en su orden: código => nombre en su idioma. */
    public const LANGUAGES = [
        'es' => 'Español',
        'en' => 'English',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'pt' => 'Português',
        'it' => 'Italiano',
    ];

    /** Traducidos pero ocultos. Para activar uno, pasarlo a LANGUAGES. */
    public const HIDDEN_LANGUAGES = [
        'ca' => 'Valencià',
        'gl' => 'Galego',
        'eu' => 'Euskara',
        'ro' => 'Română',
    ];

    public static function supports(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::LANGUAGES);
    }

    /**
     * Aplica el idioma elegido por el usuario (guardado en sesión).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (self::supports($locale)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
