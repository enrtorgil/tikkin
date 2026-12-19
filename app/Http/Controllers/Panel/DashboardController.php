<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Día seleccionado por el filtro (por defecto hoy, nunca futuro)
        $day = today();
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day'))) {
            $parsed = Carbon::parse($request->query('day'))->startOfDay();
            if ($parsed->lte(today())) {
                $day = $parsed;
            }
        }

        $activeWorkers = User::query()
            ->where('active', true)
            ->where('role', User::ROLE_USER)
            ->count();

        // Métricas del día seleccionado y del día anterior (para comparar)
        [$workedCount, $daySeconds] = $this->dayMetrics($day);
        [$prevWorkedCount, $prevSeconds] = $this->dayMetrics($day->copy()->subDay());

        $notClockedIn = max(0, $activeWorkers - $workedCount);
        $prevNotClockedIn = max(0, $activeWorkers - $prevWorkedCount);

        // Turnos abiertos ahora mismo (en vivo, independiente del día)
        $openEntries = TimeEntry::open()->orderBy('clock_in')->get();

        $maxDurationEnabled = Setting::enabled('feature_duracion_maxima');

        // Hoy, en vivo (en turno / en pausa / finalizado / sin fichar). Un día pasado
        // no tiene estados en vivo: cada trabajador fichó o no, como en las tarjetas.
        $roster = $day->isToday()
            ? $this->roster($openEntries, $maxDurationEnabled)
            : $this->rosterOn($day);

        // Geolocalización: el fichaje con ubicación más reciente DE CADA TRABAJADOR, sin
        // atarlo al día elegido arriba. Un trabajador con varias pausas ese día genera
        // varios fichajes con ubicación y llenaba la tira él solo, dejando fuera al resto
        // del equipo; con un id por usuario cada uno aparece como mucho una vez y el
        // historial completo queda para "Ver todas" (/panel/map).
        $geolocationEnabled = Setting::enabled('feature_geolocalizacion');
        $geoEntries = collect();

        if ($geolocationEnabled) {
            $latestPerWorker = TimeEntry::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->selectRaw('user_id, MAX(clock_in) as clock_in')
                ->groupBy('user_id');

            $geoEntries = TimeEntry::query()
                ->joinSub($latestPerWorker, 'latest', fn ($join) => $join
                    ->on('time_entries.user_id', '=', 'latest.user_id')
                    ->on('time_entries.clock_in', '=', 'latest.clock_in'))
                ->with('user:id,name,max_shift_duration')
                ->orderByDesc('time_entries.clock_in')
                ->limit(12)
                ->get(['time_entries.*']);
        }

        return view('panel.dashboard', [
            'day' => $day,
            'isToday' => $day->isToday(),
            'activeWorkers' => $activeWorkers,
            'workedCount' => $workedCount,
            'workedDelta' => $workedCount - $prevWorkedCount,
            'notClockedIn' => $notClockedIn,
            'notClockedDelta' => $notClockedIn - $prevNotClockedIn,
            'daySeconds' => $daySeconds,
            'secondsDelta' => $daySeconds - $prevSeconds,
            'clockedInCount' => $openEntries->count(),
            'roster' => $roster,
            'onShiftCount' => $roster->where('status', 'open')->count(),
            'pausedCount' => $roster->where('status', 'paused')->count(),
            'doneCount' => $roster->where('status', 'done')->count(),
            'absentCount' => $roster->where('status', 'absent')->count(),
            'feed' => $this->feed(),
            'maxDurationEnabled' => $maxDurationEnabled,
            'geolocationEnabled' => $geolocationEnabled,
            'geoEntries' => $geoEntries,
        ]);
    }

    /**
     * Trabajadores activos con su estado de fichaje, ordenados: en turno primero
     * (los que superan su máximo arriba), luego en pausa, sin fichar y por último
     * los que ya finalizaron.
     *
     * @param  Collection<int, TimeEntry>  $openEntries
     * @return Collection<int, object>
     */
    private function roster($openEntries, bool $maxDurationEnabled)
    {
        $now = now();
        $openByUser = $openEntries->keyBy('user_id');

        // Fichajes de ayer y hoy: necesarios para localizar la jornada actual
        // y detectar turnos nocturnos que empezaron el día anterior.
        $recentEntries = TimeEntry::query()
            ->whereBetween('clock_in', [$now->copy()->subDay()->startOfDay(), $now->copy()->endOfDay()])
            ->get(['id', 'user_id', 'clock_in', 'clock_out', 'end_reason'])
            ->groupBy('user_id');

        // Orden de estados: en turno, en pausa, sin fichar, finalizado
        $order = ['open' => 0, 'paused' => 1, 'absent' => 2, 'done' => 3];

        return User::query()
            ->where('active', true)
            ->where('role', User::ROLE_USER)
            ->get(['id', 'name', 'max_shift_duration'])
            ->map(function (User $user) use ($openByUser, $recentEntries, $now, $maxDurationEnabled) {
                $open = $openByUser->get($user->id);
                $entries = $recentEntries->get($user->id) ?? collect();
                $todays = $entries->filter(fn (TimeEntry $e) => $e->clock_in->isSameDay($now));
                $maxMinutes = $user->effectiveMaxShiftDuration();

                // La jornada, no el segmento: tras una pausa el turno abierto empieza
                // al reanudar, pero el trabajador lleva fichado desde antes. Midiendo
                // el segmento, el panel decía "desde las 09:05 - 3 min" mientras el
                // trabajador veía "desde las 08:30 - 38 min" en su pantalla.
                [$sessionStart, $workedBefore] = $open ? $open->sessionContext($entries) : [null, 0];
                $sessionSeconds = $open ? $workedBefore + $open->durationInSeconds() : 0;

                return (object) [
                    'id' => $user->id,
                    'name' => $user->name,
                    'status' => $user->shiftStatus($now, $open, $entries),
                    'clockIn' => $sessionStart,
                    // El cronómetro cuenta desde la reanudación y suma lo ya trabajado
                    // antes de la pausa, así la pausa no entra en el total.
                    'segmentStart' => $open?->clock_in,
                    'workedBefore' => $workedBefore,
                    'todaySeconds' => (int) $todays->sum(fn (TimeEntry $e) => $e->durationInSeconds()),
                    // Con el toggle apagado nunca hay exceso: si no, el borde y la hora
                    // en rojo seguían saliendo aunque la función estuviera desactivada.
                    // El tope es de jornada, igual que en `entries:auto-close`.
                    'overMax' => $maxDurationEnabled && $open && $maxMinutes !== null
                        && $sessionSeconds > $maxMinutes * 60,
                ];
            })
            // Dentro de "en turno" los más antiguos arriba; el resto por nombre
            ->sortBy(fn (object $row) => sprintf(
                '%d-%s',
                $order[$row->status],
                $row->status === 'open' && $row->clockIn
                    ? str_pad((string) $row->clockIn->timestamp, 12, '0', STR_PAD_LEFT)
                    : mb_strtolower($row->name),
            ))
            ->values();
    }

    /**
     * Estado del personal en un día pasado: fichó (con sus horas) o no fichó.
     *
     * @return Collection<int, object>
     */
    private function rosterOn(Carbon $day)
    {
        $entries = TimeEntry::query()
            ->whereBetween('clock_in', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->get(['id', 'user_id', 'clock_in', 'clock_out'])
            ->groupBy('user_id');

        return User::query()
            ->where('active', true)
            ->where('role', User::ROLE_USER)
            ->get(['id', 'name'])
            ->map(function (User $user) use ($entries) {
                $own = $entries->get($user->id) ?? collect();

                return (object) [
                    'id' => $user->id,
                    'name' => $user->name,
                    'status' => $own->isEmpty() ? 'absent' : 'done',
                    'clockIn' => null,
                    'segmentStart' => null,
                    'workedBefore' => 0,
                    'todaySeconds' => (int) $own->sum(fn (TimeEntry $entry) => $entry->durationInSeconds()),
                    'overMax' => false,
                ];
            })
            ->sortBy(fn (object $row) => ($row->status === 'absent' ? '0-' : '1-').mb_strtolower($row->name))
            ->values();
    }

    /**
     * Feed de actividad reciente: cada entrada/salida de las últimas 48 h como
     * un evento, del más reciente al más antiguo (máx. 12). No depende del día
     * natural, así el feed sigue mostrando lo último aunque cruce la medianoche.
     *
     * @return Collection<int, object>
     */
    private function feed()
    {
        $since = now()->subDays(2);
        $events = collect();

        TimeEntry::query()
            ->where(fn ($query) => $query->where('clock_in', '>=', $since)->orWhere('clock_out', '>=', $since))
            ->with('user:id,name,avatar_path')
            ->get()
            ->each(function (TimeEntry $entry) use ($events, $since) {
                $id = $entry->user?->id;
                $name = $entry->user?->name ?? '—';
                $avatar = $entry->user?->avatarUrl();

                if ($entry->clock_in->gte($since) && $entry->clock_in->lte(now())) {
                    $events->push((object) ['id' => $id, 'name' => $name, 'avatar' => $avatar, 'type' => 'in', 'at' => $entry->clock_in]);
                }
                if ($entry->clock_out && $entry->clock_out->gte($since) && $entry->clock_out->lte(now())) {
                    $events->push((object) ['id' => $id, 'name' => $name, 'avatar' => $avatar, 'type' => 'out', 'at' => $entry->clock_out]);
                }
            });

        return $events->sortByDesc('at')->take(12)->values();
    }

    /**
     * Trabajadores distintos que ficharon ese día y segundos totales trabajados.
     * Un turno se imputa al día en que EMPIEZA (clock_in): un turno nocturno que
     * cruza la medianoche cuenta entero en su día de inicio, no se parte a las 00:00.
     *
     * @return array{0: int, 1: int}
     */
    private function dayMetrics(Carbon $day): array
    {
        $entries = TimeEntry::query()
            ->whereBetween('clock_in', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])
            ->get();

        return [
            $entries->pluck('user_id')->unique()->count(),
            (int) $entries->sum(fn (TimeEntry $entry) => $entry->durationInSeconds()),
        ];
    }
}
