<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Idiomas disponibles: código => nombre en su propio idioma.
     * Fuente única para el selector de idioma y la ruta que lo cambia.
     *
     * El orden es el del selector: castellano (por defecto) e inglés arriba, después
     * el resto. Reordenar = mover líneas aquí.
     */
    public const LANGUAGES = [
        'es' => 'Español',
        'en' => 'English',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'pt' => 'Português',
        'it' => 'Italiano',
    ];

    /**
     * Traducidos pero apagados: no salen en el selector, la ruta no los acepta y
     * quien los tuviera en sesión vuelve al idioma por defecto. Para encender uno,
     * pasar su línea a LANGUAGES. Las pruebas de traducción los siguen revisando
     * para que no se queden atrás.
     *
     * `ca` es el código ISO de la lengua (compartido con el catalán) y se queda:
     * cambiarlo rompería `lang/ca`. Lo que se muestra es «Valencià».
     */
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
