<?php

namespace App\Support;

/**
 * Resume un user agent en «Navegador - Sistema». Heurística a propósito: la cadena
 * completa se guarda y se enseña al pasar el ratón, así que fallar no pierde nada.
 */
class UserAgent
{
    private const BROWSERS = [
        // Edge y Opera antes que Chrome: sus cadenas también contienen "Chrome/".
        'Edge' => '/(?:Edg|Edge)\/(\d+)/',
        'Opera' => '/(?:OPR|Opera)\/(\d+)/',
        'Samsung Internet' => '/SamsungBrowser\/(\d+)/',
        'Firefox' => '/Firefox\/(\d+)/',
        'Chrome' => '/Chrome\/(\d+)/',
        'Safari' => '/Version\/(\d+).*Safari/',
    ];

    private const WINDOWS = [
        '10.0' => 'Windows 10/11',
        '6.3' => 'Windows 8.1',
        '6.2' => 'Windows 8',
        '6.1' => 'Windows 7',
    ];

    public static function summarize(?string $agent): ?string
    {
        if ($agent === null || trim($agent) === '') {
            return null;
        }

        $parts = array_filter([self::browser($agent), self::system($agent)]);

        return $parts === []
            ? mb_strimwidth($agent, 0, 40, '…')
            : implode(' - ', $parts);
    }

    private static function browser(string $agent): ?string
    {
        foreach (self::BROWSERS as $name => $pattern) {
            if (preg_match($pattern, $agent, $matches)) {
                return $name.' '.$matches[1];
            }
        }

        return null;
    }

    private static function system(string $agent): ?string
    {
        // Android antes que Linux: todo Android dice también "Linux".
        if (preg_match('/Android (\d+)/', $agent, $matches)) {
            return 'Android '.$matches[1];
        }

        if (preg_match('/(iPhone|iPad).*OS (\d+)/', $agent, $matches)) {
            return ($matches[1] === 'iPad' ? 'iPadOS ' : 'iOS ').$matches[2];
        }

        if (preg_match('/Windows NT ([\d.]+)/', $agent, $matches)) {
            return self::WINDOWS[$matches[1]] ?? 'Windows NT '.$matches[1];
        }

        if (preg_match('/Mac OS X (\d+[._]\d+)/', $agent, $matches)) {
            return 'macOS '.str_replace('_', '.', $matches[1]);
        }

        return str_contains($agent, 'Linux') ? 'Linux' : null;
    }
}
