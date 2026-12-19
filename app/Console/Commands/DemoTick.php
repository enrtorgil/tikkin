<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Hace fichar a la plantilla de la demo según su plan del día, para que el panel
 * tenga gente en turno, en pausa y sin fichar a cualquier hora. Cada paso se hace
 * una sola vez: si un visitante borra o cambia un fichaje, no se vuelve a crear.
 */
class DemoTick extends Command
{
    protected $signature = 'demo:tick';

    protected $description = 'Ficha por la plantilla de la demo según su plan del día';

    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('Solo funciona con APP_DEMO=true.');

            return self::FAILURE;
        }

        if (! Setting::enabled('feature_control_turnos')) {
            return self::SUCCESS;
        }

        $now = now();
        $located = Setting::enabled('feature_geolocalizacion');
        $staff = User::query()->where('active', true)->whereIn('nif', Demo::staffNifs())->get();

        foreach ($staff as $worker) {
            foreach (Demo::plan($worker, $now->copy()->startOfDay()) as $i => $shift) {
                $key = "demo:{$now->toDateString()}:{$worker->id}:{$i}";

                if ($shift['in']->lte($now) && ! Cache::has("{$key}:in")) {
                    $busy = $worker->timeEntries()->whereNull('clock_out')->exists();
                    [$lat, $lng] = Demo::coords($worker->id);

                    $entry = $busy ? null : TimeEntry::query()->create([
                        'user_id' => $worker->id,
                        'clock_in' => $shift['in'],
                        'latitude' => $located ? $lat : null,
                        'longitude' => $located ? $lng : null,
                    ]);

                    Cache::put("{$key}:in", $entry?->id ?? 0, now()->addDays(2));
                }

                if ($shift['out']->lte($now) && Cache::has("{$key}:in") && ! Cache::has("{$key}:out")) {
                    [$lat, $lng] = Demo::coords($worker->id);

                    TimeEntry::query()->whereNull('clock_out')->find(Cache::get("{$key}:in"))?->update([
                        'clock_out' => $shift['out'],
                        'end_reason' => $shift['reason'],
                        'clock_out_latitude' => $located ? $lat : null,
                        'clock_out_longitude' => $located ? $lng : null,
                    ]);

                    Cache::put("{$key}:out", true, now()->addDays(2));
                }
            }
        }

        return self::SUCCESS;
    }
}
