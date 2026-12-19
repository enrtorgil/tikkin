<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Support\AbsenceCalendar;
use App\Support\Demo;
use App\Support\HoursBalance;
use App\Support\Impersonation;
use App\Support\WorkerReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClockController extends Controller
{
    /**
     * Pantalla de fichaje del trabajador: estado, botón único, resumen y últimos fichajes.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        // Horas de hoy: turnos con entrada hoy (el abierto cuenta hasta ahora)
        $todaySeconds = (int) $user->timeEntries()
            ->whereBetween('clock_in', [now()->startOfDay(), now()->endOfDay()])
            ->get()
            ->sum(fn ($entry) => $entry->durationInSeconds());

        // Resumen del período de contrato: semana natural (o mes si el contrato es mensual)
        $period = $user->contract_period === 'month' ? 'month' : 'week';
        $periodStart = $period === 'month' ? now()->startOfMonth() : now()->startOfWeek();
        $periodEnd = $period === 'month' ? now()->endOfMonth() : now()->endOfWeek();

        // Total del período incluyendo el turno abierto (cuenta hasta ahora), como en "Hoy"
        $periodSeconds = (int) $user->timeEntries()
            ->whereBetween('clock_in', [$periodStart, $periodEnd])
            ->get()
            ->sum(fn ($entry) => $entry->durationInSeconds());

        // Solo para las horas esperadas de contrato (prorrateadas al período)
        $periodExpectedHours = (new WorkerReport($user, $periodStart, $periodEnd))->expectedHours;

        // Bolsa de horas acumulada (saldo desde la fecha de corte del trabajador)
        $balance = new HoursBalance($user);
        $hoursBalanceTotal = $balance->hasContract() ? $balance->total() : null;

        // Estado de pausa: sin turno abierto pero el último fichaje se cerró como
        // pausa y sigue siendo de la jornada actual (hoy o hace poco → nocturno).
        $openEntry = $user->openTimeEntry;
        $lastEntry = $user->timeEntries()->orderByDesc('clock_in')->first();
        $onBreak = ! $openEntry && $lastEntry?->isBreak()
            && ($lastEntry->clock_in->isToday() || ($lastEntry->clock_out && $lastEntry->clock_out->diffInHours(now()) < 6));

        // Sesión del turno abierto: inicio real de la jornada y tiempo ya trabajado
        // en segmentos anteriores (para que el cronómetro no reinicie al reanudar).
        [$sessionStart, $sessionWorkedSeconds] = $openEntry
            ? $openEntry->sessionContext()
            : [null, 0];

        // En pausa: tiempo ya trabajado en la sesión (incluye el segmento pausado).
        $pausedWorkedSeconds = 0;
        if ($onBreak) {
            [$sessionStart, $preceding] = $lastEntry->sessionContext();
            $pausedWorkedSeconds = $preceding + $lastEntry->durationInSeconds();
        }

        return view('clock.show', [
            'user' => $user,
            'openEntry' => $openEntry,
            'onBreak' => $onBreak,
            'breakSince' => $onBreak ? $lastEntry->clock_out : null,
            'sessionStart' => $sessionStart,
            'sessionWorkedSeconds' => $sessionWorkedSeconds,
            'pausedWorkedSeconds' => $pausedWorkedSeconds,
            'lastEntries' => $user->timeEntries()
                ->whereNotNull('clock_out')
                ->orderByDesc('clock_in')
                ->limit(5)
                ->get(),
            'todaySeconds' => $todaySeconds,
            'period' => $period,
            'periodSeconds' => $periodSeconds,
            'periodExpectedHours' => $periodExpectedHours,
            'hoursBalanceTotal' => $hoursBalanceTotal,
            'clockingEnabled' => Setting::enabled('feature_control_turnos'),
            'geolocationEnabled' => Setting::enabled('feature_geolocalizacion'),
        ]);
    }

    /**
     * Historial del propio trabajador: un mes agrupado por días, con pausas
     * (huecos entre turnos del mismo día) y totales.
     */
    public function history(Request $request): View
    {
        $user = $request->user();

        $month = now()->startOfMonth();
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))) {
            $month = Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth();
        }

        $entries = $user->timeEntries()
            ->whereBetween('clock_in', [$month, $month->copy()->endOfMonth()])
            ->orderBy('clock_in')
            ->get();

        // Agrupa por "jornada": un hueco < 6 h entre turnos consecutivos se
        // considera una pausa (aunque cruce la medianoche); un hueco mayor abre
        // una jornada nueva. Así un turno nocturno partido queda en una sola tarjeta.
        $currentDay = null;
        $previous = null;
        $days = $entries
            ->groupBy(function ($entry) use (&$currentDay, &$previous) {
                $gap = $previous?->clock_out
                    ? $previous->clock_out->diffInSeconds($entry->clock_in, false)
                    : null;

                if ($gap === null || $gap < 0 || $gap >= TimeEntry::SAME_SESSION_GAP_SECONDS) {
                    $currentDay = $entry->clock_in->toDateString();
                }

                $previous = $entry;

                return $currentDay;
            })
            ->map(function ($dayEntries) {
                $rows = collect();
                $breakSeconds = 0;
                $previous = null;

                foreach ($dayEntries as $entry) {
                    if ($previous?->clock_out !== null && $entry->clock_in->gt($previous->clock_out)) {
                        $seconds = (int) $previous->clock_out->diffInSeconds($entry->clock_in);
                        $breakSeconds += $seconds;
                        $rows->push(['type' => 'break', 'from' => $previous->clock_out, 'to' => $entry->clock_in, 'seconds' => $seconds]);
                    }

                    $rows->push(['type' => 'entry', 'entry' => $entry]);
                    $previous = $entry;
                }

                return [
                    // Se muestran con el fichaje más reciente del día arriba
                    'rows' => $rows->reverse()->values(),
                    'totalSeconds' => (int) $dayEntries->sum(fn ($entry) => $entry->durationInSeconds()),
                    'breakSeconds' => $breakSeconds,
                ];
            })
            ->sortKeysDesc();

        return view('clock.history', [
            'month' => $month,
            'days' => $days,
            'monthSeconds' => (int) $entries->sum(fn ($entry) => $entry->durationInSeconds()),
            'pendingEntryIds' => TimeEntryIncident::query()
                ->where('status', TimeEntryIncident::STATUS_PENDING)
                ->whereIn('time_entry_id', $entries->pluck('id'))
                ->pluck('time_entry_id')
                ->all(),
        ]);
    }

    public function incidents(Request $request): View
    {
        $own = TimeEntryIncident::query()->where('user_id', $request->user()->id);

        $status = $request->query('status');
        $status = in_array($status, TimeEntryIncident::STATUSES, true) ? $status : null;

        return view('clock.incidents', [
            'status' => $status,
            'counts' => (clone $own)->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status'),
            'incidents' => $own
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with('author:id,name')
                ->orderByDesc('created_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function calendar(Request $request): Response
    {
        $year = (int) $request->query('year', now()->year);

        abort_unless($year >= 2000 && $year <= 2100, 404);

        return AbsenceCalendar::pdf($request->user(), $year);
    }

    /**
     * Solicitud de corrección del trabajador: crea una incidencia pendiente
     * que un admin aprueba (aplicándola) o rechaza.
     */
    public function requestChange(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entry_id' => ['required', 'integer'],
            'type' => ['required', 'in:edit,delete'],
            'proposed_clock_in' => ['required_if:type,edit', 'nullable', 'date', 'before_or_equal:now'],
            'proposed_clock_out' => ['nullable', 'date', 'after:proposed_clock_in'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        // findOrFail sobre la relación: un trabajador solo actúa sobre lo suyo
        $entry = $request->user()->timeEntries()->findOrFail($validated['entry_id']);

        if ($entry->incidents()->where('status', TimeEntryIncident::STATUS_PENDING)->exists()) {
            return back()->withErrors(['entry_id' => __('app.clock.request_already_pending')]);
        }

        $isEdit = $validated['type'] === TimeEntryIncident::ACTION_EDIT;

        // Turno en curso: se corrige la entrada y punto. La salida la pone el
        // trabajador al finalizar, no una solicitud (el formulario ni la ofrece).
        if ($entry->isOpen()) {
            $validated['proposed_clock_out'] = null;
        }

        TimeEntryIncident::create([
            'time_entry_id' => $entry->id,
            'user_id' => $entry->user_id,
            'created_by' => Impersonation::actorId(),
            'action' => $validated['type'],
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => $validated['reason'],
            'old_clock_in' => $entry->clock_in,
            'old_clock_out' => $entry->clock_out,
            'new_clock_in' => $isEdit ? $validated['proposed_clock_in'] : null,
            'new_clock_out' => $isEdit ? ($validated['proposed_clock_out'] ?? null) : null,
        ]);

        return redirect()
            ->route('clock.history', ['month' => $entry->clock_in->format('Y-m')])
            ->with('status', __('app.clock.request_sent'));
    }

    /**
     * Solicitud de ALTA de un fichaje olvidado: crea una incidencia pendiente de
     * tipo 'create' que un admin aprueba (creando el fichaje) o rechaza.
     */
    public function requestCreate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'proposed_clock_in' => ['required', 'date', 'before_or_equal:now'],
            'proposed_clock_out' => ['nullable', 'date', 'after:proposed_clock_in', 'before_or_equal:now'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        TimeEntryIncident::create([
            'time_entry_id' => null,
            'user_id' => $request->user()->id,
            'created_by' => Impersonation::actorId(),
            'action' => TimeEntryIncident::ACTION_CREATE,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => $validated['reason'],
            'new_clock_in' => $validated['proposed_clock_in'],
            'new_clock_out' => $validated['proposed_clock_out'] ?? null,
        ]);

        return redirect()
            ->route('clock.history', ['month' => Carbon::parse($validated['proposed_clock_in'])->format('Y-m')])
            ->with('status', __('app.clock.request_sent'));
    }

    /**
     * Acciones de fichaje del trabajador:
     *   start   → inicia (o reanuda) turno: nueva entrada abierta.
     *   pause   → cierra el turno abierto como pausa (reanudará más tarde).
     *   finish  → cierra el turno abierto como fin de jornada; si está en pausa,
     *             marca el último segmento como fin de jornada.
     */
    public function toggle(Request $request): RedirectResponse
    {
        if (! Setting::enabled('feature_control_turnos')) {
            return redirect()->route('clock.show')
                ->with('error', __('app.clock.disabled'));
        }

        $validated = $request->validate([
            'action' => ['nullable', 'in:start,pause,finish'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();

        // Sin acción explícita es un toggle: con turno abierto se finaliza, si no se
        // inicia. (La UI siempre manda la acción; esto cubre un POST pelado.) Resolverlo
        // aquí permite que un `start` explícito repetido sea idempotente en vez de
        // caer en la rama de «finish» y cerrar el turno recién abierto.
        $action = $validated['action'] ?? ($user->timeEntries()->whereNull('clock_out')->exists() ? 'finish' : 'start');

        // La posición se guarda en la columna que toca según lo que se esté fichando:
        // al abrir el turno es dónde entró, al cerrarlo es dónde salió. Antes solo se
        // guardaba la de entrada y la de salida llegaba al servidor y se tiraba.
        $geolocation = Setting::enabled('feature_geolocalizacion');
        $latitude = $geolocation ? ($validated['latitude'] ?? null) : null;
        $longitude = $geolocation ? ($validated['longitude'] ?? null) : null;

        if (Demo::enabled() && $latitude !== null) {
            [$latitude, $longitude] = Demo::coords($user->id);
        }

        $coords = ['latitude' => $latitude, 'longitude' => $longitude];
        $exitCoords = ['clock_out_latitude' => $latitude, 'clock_out_longitude' => $longitude];

        // Coherencia trabajo/no-trabajo: no se puede fichar sobre una ausencia ya
        // registrada. Sin esto el saldo se infla con horas fantasma, porque la ausencia
        // baja el objetivo del día Y el fichaje suma lo trabajado.
        if ($action === 'start' && ($absence = Absence::coveringMoment($user->id, now())) !== null) {
            return redirect()->route('clock.show')
                ->with('error', __('app.clock.absence_blocks_clock_in', [
                    'type' => mb_strtolower(__('app.absences.types.'.$absence->type)),
                ]));
        }

        // Un fichaje hecho por soporte suplantando NO lo registró el trabajador, así
        // que deja incidencia como cualquier otra escritura ajena.
        $trace = function (TimeEntry $entry, string $incidentAction, ?Carbon $oldClockOut = null) use ($user) {
            if (! Impersonation::active()) {
                return;
            }

            TimeEntryIncident::create([
                'time_entry_id' => $entry->id,
                'user_id' => $user->id,
                'created_by' => Impersonation::actorId(),
                'action' => $incidentAction,
                'status' => TimeEntryIncident::STATUS_APPROVED,
                'resolved_by' => Impersonation::actorId(),
                'resolved_at' => now(),
                'reason' => __('app.incidents.impersonated_clock_reason'),
                'old_clock_in' => $incidentAction === TimeEntryIncident::ACTION_CREATE ? null : $entry->clock_in,
                'old_clock_out' => $oldClockOut,
                'new_clock_in' => $entry->clock_in,
                'new_clock_out' => $entry->clock_out,
            ]);
        };

        // Transacción con bloqueo para evitar turnos duplicados por doble envío
        $message = DB::transaction(function () use ($user, $coords, $exitCoords, $action, $trace) {
            $open = $user->timeEntries()
                ->whereNull('clock_out')
                ->latest('clock_in')
                ->lockForUpdate()
                ->first();

            if ($open) {
                // Doble envío de INICIAR: ya hay turno abierto. Sin esto caía en la
                // rama de «finish» y cerraba el turno recién abierto (0 min).
                if ($action === 'start') {
                    return __('app.clock.already_clocked_in', ['time' => $open->clock_in->format('H:i')]);
                }

                if ($action === 'pause') {
                    $open->update(['clock_out' => now(), 'end_reason' => TimeEntry::END_BREAK] + $exitCoords);
                    $trace($open, TimeEntryIncident::ACTION_EDIT);

                    return __('app.clock.pause_registered', ['time' => $open->clock_out->format('H:i')]);
                }

                // finish: cierra la jornada
                $open->update(['clock_out' => now(), 'end_reason' => TimeEntry::END_SHIFT] + $exitCoords);
                $trace($open, TimeEntryIncident::ACTION_EDIT);

                $minutes = intdiv($open->durationInSeconds(), 60);

                return __('app.clock.clock_out_registered', [
                    'time' => $open->clock_out->format('H:i'),
                    'duration' => sprintf('%dh %02dmin', intdiv($minutes, 60), $minutes % 60),
                ]);
            }

            // Sin turno abierto: finalizar desde una pausa (relabel del último segmento)
            if ($action === 'finish') {
                $lastBreak = $user->timeEntries()
                    ->whereNotNull('clock_out')
                    ->where('end_reason', TimeEntry::END_BREAK)
                    ->where('clock_in', '>=', now()->subDay())
                    ->latest('clock_in')
                    ->lockForUpdate()
                    ->first();

                if ($lastBreak) {
                    $lastBreak->update(['end_reason' => TimeEntry::END_SHIFT]);
                    $trace($lastBreak, TimeEntryIncident::ACTION_EDIT, $lastBreak->clock_out);
                }

                return __('app.clock.shift_ended');
            }

            // Doble envío de PAUSA: ya está pausado (no hay turno abierto). Sin esto
            // caía en la rama de «start» y creaba trabajo nuevo durante la pausa.
            if ($action === 'pause') {
                return __('app.clock.already_paused');
            }

            // start / reanudar: nueva entrada abierta
            $entry = $user->timeEntries()->create(['clock_in' => now()] + $coords);
            $trace($entry, TimeEntryIncident::ACTION_CREATE);

            // "Reanudar" solo si el turno anterior se cerró como PAUSA hace poco; si
            // se finalizó la jornada (o pasó tiempo), es un turno nuevo, no una
            // reanudación. Coherente con sessionContext().
            $previousClosed = $user->timeEntries()
                ->whereNotNull('clock_out')
                ->where('id', '!=', $entry->id)
                ->latest('clock_in')
                ->first();

            $resumed = $previousClosed?->end_reason === TimeEntry::END_BREAK
            && $previousClosed->clock_out->diffInHours(now()) < 6;

            return $resumed
                ? __('app.clock.resume_registered', ['time' => $entry->clock_in->format('H:i')])
                : __('app.clock.clock_in_registered', ['time' => $entry->clock_in->format('H:i')]);
        });

        return redirect()->route('clock.show')->with('status', $message);
    }
}
