<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Mapa de fichajes geolocalizados.
 *
 * Cada `time_entry` guarda DOS posiciones (dónde entró y dónde salió), así que en el
 * mapa una fila de la tabla se convierte en hasta dos puntos. Se aplanan a «eventos»
 * para que el listado y los marcadores hablen el mismo idioma que el trabajador:
 * una entrada y una salida, no un turno.
 */
class MapController extends Controller
{
    /** Techo duro: evita respuestas enormes si se piden todos los trabajadores de un año. */
    private const MAX_EVENTS = 1000;

    private const RECENT_ENTRIES = 10;

    public function index(): View
    {
        return view('panel.map.index', [
            'workers' => User::query()
                ->where('role', User::ROLE_USER)
                ->orderBy('name')
                ->get(['id', 'name', 'active']),
            'geolocationEnabled' => Setting::enabled('feature_geolocalizacion'),
        ]);
    }

    /**
     * Eventos del rango para pintar el mapa y el listado.
     */
    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'worker_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'in:in,out'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : now()->endOfDay();

        $entries = TimeEntry::query()
            ->join('users', 'users.id', '=', 'time_entries.user_id')
            ->select([
                'time_entries.id', 'time_entries.user_id',
                'time_entries.clock_in', 'time_entries.clock_out',
                'time_entries.latitude', 'time_entries.longitude',
                'time_entries.clock_out_latitude', 'time_entries.clock_out_longitude',
                'users.name as worker',
            ])
            ->whereBetween('time_entries.clock_in', [$from, $to])
            ->when(
                filled($filters['worker_id'] ?? null),
                fn ($query) => $query->where('time_entries.user_id', (int) $filters['worker_id']),
            )
            ->orderByDesc('time_entries.clock_in')
            ->get();

        $events = $this->toEvents($entries, $filters['type'] ?? null);

        return response()->json([
            'events' => $events->take(self::MAX_EVENTS)->values(),
            'total' => $events->count(),
            'capped' => $events->count() > self::MAX_EVENTS,
            'from' => $from->format('d/m/Y'),
            'to' => $to->format('d/m/Y'),
        ]);
    }

    /**
     * Resumen de un trabajador en el rango: lo que se enseña al pinchar un marcador.
     * Da contexto («¿qué más hizo este día?») sin salir del mapa.
     */
    public function worker(Request $request, User $user): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : now()->endOfDay();

        $entries = $user->timeEntries()
            ->whereBetween('clock_in', [$from, $to])
            ->orderByDesc('clock_in')
            ->get();

        // Solo turnos cerrados: uno abierto contaría hasta ahora e inflaría el total.
        $seconds = (int) $entries->filter(fn (TimeEntry $entry) => $entry->clock_out !== null)
            ->sum(fn (TimeEntry $entry) => $entry->durationInSeconds());
        $minutes = intdiv($seconds, 60);

        return response()->json([
            'name' => $user->name,
            'nif' => $user->nif,
            'avatar' => $user->avatarUrl(),
            'range' => $from->format('d/m/Y').' – '.$to->format('d/m/Y'),
            'entries_count' => $entries->count(),
            'located_count' => $entries->filter(fn (TimeEntry $entry) => $entry->latitude !== null
                || $entry->clock_out_latitude !== null)->count(),
            'worked' => sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60),
            'days' => $entries->groupBy(fn (TimeEntry $entry) => $entry->clock_in->toDateString())->count(),
            'recent' => $entries->take(self::RECENT_ENTRIES)->map(fn (TimeEntry $entry) => [
                'date' => $entry->clock_in->format('d/m/Y'),
                'in' => $entry->clock_in->format('H:i'),
                'out' => $entry->clock_out?->format('H:i'),
                'located' => $entry->latitude !== null || $entry->clock_out_latitude !== null,
            ])->values(),
        ]);
    }

    /**
     * Aplana los turnos a eventos de entrada y salida. Un turno sin salida (abierto)
     * solo aporta su entrada; un fichaje sin coordenadas se queda en el listado pero
     * fuera del mapa, para que el total cuadre con lo que hay registrado.
     *
     * @param  Collection<int, TimeEntry>  $entries
     * @return Collection<int, array<string, mixed>>
     */
    private function toEvents($entries, ?string $type)
    {
        $events = collect();

        foreach ($entries as $entry) {
            if ($type !== 'out') {
                $events->push($this->event($entry, 'in', $entry->clock_in, $entry->latitude, $entry->longitude));
            }

            if ($type !== 'in' && $entry->clock_out !== null) {
                $events->push($this->event($entry, 'out', $entry->clock_out, $entry->clock_out_latitude, $entry->clock_out_longitude));
            }
        }

        return $events->sortByDesc('at')->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function event(TimeEntry $entry, string $type, Carbon $at, $latitude, $longitude): array
    {
        return [
            'id' => $entry->id.'-'.$type,
            'entry_id' => $entry->id,
            'user_id' => $entry->user_id,
            'worker' => $entry->worker,
            'type' => $type,
            'at' => $at->format('Y-m-d H:i:s'),
            'at_label' => $at->format('d/m/Y H:i:s'),
            'at_date' => $at->format('d/m/Y'),
            'at_time' => $at->format('H:i:s'),
            'date' => $at->format('Y-m-d'),
            'latitude' => $latitude !== null ? (float) $latitude : null,
            'longitude' => $longitude !== null ? (float) $longitude : null,
        ];
    }
}
