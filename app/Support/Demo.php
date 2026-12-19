<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Carbon;

class Demo
{
    public const WORKER_NIF = '12345678Z';

    public const WORKER_PIN = '1234';

    public const STAFF_SIZE = 18;

    public const LAT = 39.4699;

    public const LNG = -0.3763;

    public static function enabled(): bool
    {
        return (bool) config('app.demo');
    }

    /** Las cuentas que ofrece el login de la demo: nadie las puede cambiar ni desactivar. */
    public static function protects(User $user): bool
    {
        return self::enabled() && (
            in_array($user->email, [AdminSeeder::SUPERADMIN_EMAIL, AdminSeeder::ADMIN_EMAIL], true)
            || $user->nif === self::WORKER_NIF
        );
    }

    /** @return array{0: float, 1: float} */
    public static function coords(): array
    {
        return [self::LAT + mt_rand(-40, 40) / 1000, self::LNG + mt_rand(-40, 40) / 1000];
    }

    public static function nif(int $number): string
    {
        return sprintf('%08d%s', $number % 100_000_000, 'TRWAGMYFPDXBNJZSQVHLCKE'[$number % 23]);
    }

    /** @return list<string> NIF de la plantilla que ficha sola */
    public static function staffNifs(): array
    {
        return array_map(fn (int $i) => self::nif(20_000_001 + $i), range(0, self::STAFF_SIZE - 1));
    }

    /**
     * Turnos de un día para un trabajador de la plantilla, siempre los mismos para
     * ese día: entrada hacia las 8, pausa para comer y salida según su contrato.
     * Algunos días alguien falta o llega tarde.
     *
     * @return list<array{in: Carbon, out: Carbon, reason: string}>
     */
    public static function plan(User $worker, Carbon $day): array
    {
        $seed = crc32($day->toDateString().'|'.$worker->id);
        $days = $worker->effectiveWorkingDays();
        $perWeek = $worker->effectiveDaysPerWeek();

        $works = $days !== null
            ? in_array(strtolower($day->format('l')), $days, true)
            : $seed % 7 < $perWeek;

        if (! $works || $seed % 9 === 0 || self::absentAllDay($worker, $day)) {
            return [];
        }

        mt_srand($seed);

        $hours = (float) ($worker->contract_hours ?? 40);
        $daily = match ($worker->contract_period) {
            'day' => $hours,
            'month' => $hours * 12 / 52 / $perWeek,
            default => $hours / $perWeek,
        };
        $minutes = (int) round($daily * 60) + mt_rand(-15, 15);
        $late = $seed % 9 === 1 ? mt_rand(60, 110) : 0;
        $in = $day->copy()->setTime(8, 0)->addMinutes(mt_rand(-25, 45) + $late)->addSeconds(mt_rand(0, 59));

        if ($minutes < 360) {
            $plan = [['in' => $in, 'out' => $in->copy()->addMinutes($minutes), 'reason' => TimeEntry::END_SHIFT]];
        } else {
            $morning = (int) round($minutes * mt_rand(52, 56) / 100);
            $pause = $in->copy()->addMinutes($morning);
            $back = $pause->copy()->addMinutes(mt_rand(30, 70))->addSeconds(mt_rand(0, 59));
            $plan = [
                ['in' => $in, 'out' => $pause, 'reason' => TimeEntry::END_BREAK],
                ['in' => $back, 'out' => $back->copy()->addMinutes($minutes - $morning), 'reason' => TimeEntry::END_SHIFT],
            ];
        }

        mt_srand();

        return $plan;
    }

    private static function absentAllDay(User $worker, Carbon $day): bool
    {
        return Absence::query()
            ->where(fn ($query) => $query->where('user_id', $worker->id)->orWhereNull('user_id'))
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->whereNull('start_time')
            ->exists();
    }
}
