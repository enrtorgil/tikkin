<?php

namespace App\Support;

/**
 * Formato humano de duraciones en segundos ("7h 05m").
 */
class Duration
{
    public static function format(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);

        return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    }
}
