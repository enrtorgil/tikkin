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
     * El orden es el del selector y va por uso real, no alfabético: castellano
     * (por defecto), inglés y valenciano arriba; después el resto de cooficiales
     * y las de la plantilla extranjera. Reordenar = mover líneas aquí.
     *
     * `ca` es el código ISO de la lengua (compartido con el catalán) y se queda:
     * cambiarlo rompería las sesiones guardadas, las URLs y `lang/ca`. Lo que se
     * muestra es «Valencià», que es la denominación de aquí.
     */
    public const LANGUAGES = [
        'es' => 'Español',
        'en' => 'English',
        'ca' => 'Valencià',
        'gl' => 'Galego',
        'eu' => 'Euskara',
        'fr' => 'Français',
        'ro' => 'Română',
        'pt' => 'Português',
        'it' => 'Italiano',
        'de' => 'Deutsch',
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
