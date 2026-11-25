<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = Cache::rememberForever(
            "settings.{$key}",
            fn () => static::query()->where('key', $key)->value('value'),
        );

        return $value ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget("settings.{$key}");
    }

    /**
     * Feature toggles: guardados como '1'/'0'.
     */
    public static function enabled(string $feature): bool
    {
        return static::get($feature) === '1';
    }

    /**
     * Patrón de trabajo genérico de la empresa: días fijos, o null si el patrón por
     * defecto es rotativo. Lo usa el trabajador que no tiene patrón propio.
     *
     * @return list<string>|null
     */
    public static function defaultWorkingDays(): ?array
    {
        if (static::get('default_work_pattern') === 'rotating') {
            return null;
        }

        $stored = array_filter(explode(',', (string) static::get('default_working_days')));

        return $stored === []
            ? User::DEFAULT_WORKING_DAYS
            : array_values(array_intersect(User::WEEKDAYS, $stored));
    }

    /** Días a la semana por defecto de la empresa (divisor del contrato). */
    public static function defaultDaysPerWeek(): int
    {
        $days = static::defaultWorkingDays();

        if ($days !== null) {
            return max(1, count($days));
        }

        return min(7, max(1, (int) (static::get('default_working_days_per_week') ?? 5)));
    }
}
