<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Tailwind v4 compila `@theme` a variables CSS y las clases `brand-*` las consumen por
 * `var()`, así que redefinirlas en `:root` repinta la app entera sin recompilar nada.
 *
 * Son paletas cerradas y no un color libre porque un tono de marca son 11 pasos:
 * elegir solo uno deja combinaciones ilegibles (blanco sobre amarillo, por ejemplo).
 */
class BrandPalette
{
    public const SETTING_KEY = 'brand_palette';

    public const DEFAULT = 'teal';

    /**
     * Los tonos claros van desplazados uno o dos pasos respecto a la rampa de Tailwind:
     * sus 500/600 originales dejaban el texto blanco del botón por debajo del naranja.
     * Se descartaron `purple` y `sky` por indistinguibles de `violet` y `cyan`.
     *
     * @var array<string, array<string, string>>
     */
    public const PALETTES = [
        'orange' => [
            '50' => '#fef6ee', '100' => '#fdead7', '200' => '#fad2ae', '300' => '#f6b27b',
            '400' => '#f18845', '500' => '#ed6a21', '600' => '#e05010', '700' => '#ba3c0e',
            '800' => '#943113', '900' => '#772a13', '950' => '#401207',
        ],
        'amber' => [
            '50' => '#fffbeb', '100' => '#fef3c7', '200' => '#fde68a', '300' => '#fcd34d',
            '400' => '#f59e0b', '500' => '#d97706', '600' => '#b45309', '700' => '#92400e',
            '800' => '#78350f', '900' => '#5a2708', '950' => '#3b1a05',
        ],
        'red' => [
            '50' => '#fef2f2', '100' => '#fee2e2', '200' => '#fecaca', '300' => '#fca5a5',
            '400' => '#f87171', '500' => '#ef4444', '600' => '#dc2626', '700' => '#b91c1c',
            '800' => '#991b1b', '900' => '#7f1d1d', '950' => '#450a0a',
        ],
        'rose' => [
            '50' => '#fff1f2', '100' => '#ffe4e6', '200' => '#fecdd3', '300' => '#fda4af',
            '400' => '#fb7185', '500' => '#f43f5e', '600' => '#e11d48', '700' => '#be123c',
            '800' => '#9f1239', '900' => '#881337', '950' => '#4c0519',
        ],
        'pink' => [
            '50' => '#fdf2f8', '100' => '#fce7f3', '200' => '#fbcfe8', '300' => '#f9a8d4',
            '400' => '#f472b6', '500' => '#ec4899', '600' => '#db2777', '700' => '#be185d',
            '800' => '#9d174d', '900' => '#831843', '950' => '#500724',
        ],
        'fuchsia' => [
            '50' => '#fdf4ff', '100' => '#fae8ff', '200' => '#f5d0fe', '300' => '#f0abfc',
            '400' => '#e879f9', '500' => '#d946ef', '600' => '#c026d3', '700' => '#a21caf',
            '800' => '#86198f', '900' => '#701a75', '950' => '#4a044e',
        ],
        'violet' => [
            '50' => '#f5f3ff', '100' => '#ede9fe', '200' => '#ddd6fe', '300' => '#c4b5fd',
            '400' => '#a78bfa', '500' => '#8b5cf6', '600' => '#7c3aed', '700' => '#6d28d9',
            '800' => '#5b21b6', '900' => '#4c1d95', '950' => '#2e1065',
        ],
        'indigo' => [
            '50' => '#eef2ff', '100' => '#e0e7ff', '200' => '#c7d2fe', '300' => '#a5b4fc',
            '400' => '#818cf8', '500' => '#6366f1', '600' => '#4f46e5', '700' => '#4338ca',
            '800' => '#3730a3', '900' => '#312e81', '950' => '#1e1b4b',
        ],
        'blue' => [
            '50' => '#eff6ff', '100' => '#dbeafe', '200' => '#bfdbfe', '300' => '#93c5fd',
            '400' => '#60a5fa', '500' => '#3b82f6', '600' => '#2563eb', '700' => '#1d4ed8',
            '800' => '#1e40af', '900' => '#1e3a8a', '950' => '#172554',
        ],
        'cyan' => [
            '50' => '#ecfeff', '100' => '#cffafe', '200' => '#a5f3fc', '300' => '#67e8f9',
            '400' => '#06b6d4', '500' => '#0891b2', '600' => '#0e7490', '700' => '#155e75',
            '800' => '#164e63', '900' => '#083344', '950' => '#052230',
        ],
        'teal' => [
            '50' => '#f0fdfa', '100' => '#ccfbf1', '200' => '#99f6e4', '300' => '#5eead4',
            '400' => '#14b8a6', '500' => '#0d9488', '600' => '#0f766e', '700' => '#115e59',
            '800' => '#134e4a', '900' => '#042f2e', '950' => '#021d1c',
        ],
        'green' => [
            '50' => '#f0fdf4', '100' => '#dcfce7', '200' => '#bbf7d0', '300' => '#86efac',
            '400' => '#22c55e', '500' => '#16a34a', '600' => '#15803d', '700' => '#166534',
            '800' => '#14532d', '900' => '#0d3b1f', '950' => '#052e16',
        ],
        'lime' => [
            '50' => '#f7fee7', '100' => '#ecfccb', '200' => '#d9f99d', '300' => '#bef264',
            '400' => '#65a30d', '500' => '#4d7c0f', '600' => '#3f6212', '700' => '#365314',
            '800' => '#2b400f', '900' => '#1f2f0b', '950' => '#141d07',
        ],
        'slate' => [
            '50' => '#f8fafc', '100' => '#f1f5f9', '200' => '#e2e8f0', '300' => '#cbd5e1',
            '400' => '#94a3b8', '500' => '#64748b', '600' => '#475569', '700' => '#334155',
            '800' => '#1e293b', '900' => '#0f172a', '950' => '#020617',
        ],
    ];

    public static function current(): string
    {
        $key = Setting::get(self::SETTING_KEY);

        return isset(self::PALETTES[$key]) ? $key : self::DEFAULT;
    }

    /**
     * @return array<string, string>
     */
    public static function shades(?string $key = null): array
    {
        return self::PALETTES[$key ?? self::current()] ?? self::PALETTES[self::DEFAULT];
    }

    /**
     * Saturación que conserva la cabecera de tabla de los PDF: el tono de marca a todo
     * color resulta chillón en un documento impreso.
     */
    public const PRINT_HEADER_SATURATION = 0.65;

    /**
     * Apaga un tono mezclándolo con su propio gris. Así baja la intensidad sin aclararlo,
     * que es lo que dejaría el texto blanco de encima por debajo de AA.
     */
    public static function desaturate(string $hex, float $keep): string
    {
        $rgb = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
        $grey = (max($rgb) + min($rgb)) / 2;

        $muted = '#';

        foreach ($rgb as $channel) {
            $muted .= sprintf('%02x', (int) round($channel * $keep + $grey * (1 - $keep)));
        }

        return $muted;
    }

    /** Declaraciones `:root` listas para un `<style>`. */
    public static function css(?string $key = null): string
    {
        $declarations = '';

        foreach (self::shades($key) as $shade => $hex) {
            $declarations .= "--color-brand-{$shade}:{$hex};";
        }

        return ':root{'.$declarations.'}';
    }

    /**
     * El icono: un check centrado en un lienzo de 64×64, con trazo grueso para que se
     * lea a 16 px. Solo se usa como favicon; dentro de la app la marca es el nombre.
     * Se guarda como vértices de un polígono, y no como trazado SVG, para poder
     * dibujarlo también fuera de un SVG.
     *
     * @var list<array{int, int}>
     */
    public const MARK = [[6, 35], [14, 27], [24, 37], [50, 11], [58, 19], [24, 53]];

    public static function markPath(): string
    {
        return 'M'.implode('L', array_map(fn (array $point) => $point[0].' '.$point[1], self::MARK)).'Z';
    }

    /**
     * El check en el color de la paleta, sin fondo. Con el navegador en oscuro usa
     * un tono más claro para que no se pierda sobre la pestaña.
     */
    public static function faviconSvg(?string $key = null): string
    {
        $shades = self::shades($key);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<style>path{fill:'.$shades['600'].'}'
            .'@media (prefers-color-scheme:dark){path{fill:'.$shades['400'].'}}</style>'
            .'<path d="'.self::markPath().'"/>'
            .'</svg>';
    }

    /**
     * Los iconos de respaldo de `public/` salen de la paleta por defecto, no de la elegida:
     * son ficheros. Se regeneran con `php artisan brand:icons`.
     */
    public static function faviconDataUri(?string $key = null): string
    {
        return 'data:image/svg+xml,'.rawurlencode(self::faviconSvg($key));
    }
}
