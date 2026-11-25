<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Formato decimal según el idioma de la sesión.
 *
 * No se usa `Illuminate\Support\Number` porque depende de ext-intl, y esto sale
 * en el PDF que se firma: si el servidor del cliente no la tiene, el informe
 * reventaría en producción. Diez idiomas caben en un mapa.
 */
class Numbers
{
    /** locale => [separador decimal, separador de millares] */
    private const SEPARATORS = [
        'es' => [',', '.'],
        'ca' => [',', '.'],
        'gl' => [',', '.'],
        'eu' => [',', '.'],
        'en' => ['.', ','],
        'fr' => [',', "\u{00A0}"],
        'ro' => [',', '.'],
        'pt' => [',', '.'],
        'it' => [',', '.'],
        'de' => [',', '.'],
    ];

    public static function format(float $value, int $decimals = 2): string
    {
        [$decimal, $thousands] = self::SEPARATORS[App::getLocale()] ?? self::SEPARATORS['es'];

        return number_format($value, $decimals, $decimal, $thousands);
    }

    /** Igual, pero sin ceros decimales de relleno ("2,5" en vez de "2,50"). */
    public static function trim(float $value, int $decimals = 1): string
    {
        [$decimal] = self::SEPARATORS[App::getLocale()] ?? self::SEPARATORS['es'];

        return rtrim(rtrim(self::format($value, $decimals), '0'), $decimal);
    }
}
