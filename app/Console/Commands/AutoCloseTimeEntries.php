<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AutoCloseTimeEntries extends Command
{
    protected $signature = 'entries:auto-close';

    protected $description = 'Cierra turnos abiertos por hora de cierre automático o duración máxima, según los toggles activos';

    public function handle(): int
    {
        $byTime = Setting::enabled('feature_cierre_automatico');
        $byDuration = Setting::enabled('feature_duracion_maxima');

        if (! $byTime && ! $byDuration) {
            $this->info('Cierre automático desactivado (toggles).');

            return self::SUCCESS;
        }

        $now = now();
        $closed = 0;

        TimeEntry::open()->with('user')->chunkById(200, function ($entries) use ($byTime, $byDuration, $now, &$closed) {
            foreach ($entries as $entry) {
                $closeAt = $this->closingTimeFor($entry, $byTime, $byDuration, $now);

                if ($closeAt !== null && $this->close($entry, $closeAt)) {
                    $closed++;
                }
            }
        });

        // Pausas colgadas: el trabajador pausó y no reanudó/finalizó; si ya pasó su
        // hora de cierre/fin de horario, se da la jornada por finalizada.
        $finalized = $byTime ? $this->finalizeHangingBreaks($now) : 0;

        $this->info("Turnos cerrados automáticamente: {$closed}. Pausas finalizadas: {$finalized}.");

        return self::SUCCESS;
    }

    /**
     * Cierra el turno y deja rastro: una incidencia aprobada "de sistema" (sin
     * autor humano) con el antes/después. Como Sesame, el cierre automático no se
     * falsea en silencio: queda registrado y el trabajador puede solicitar su
     * corrección desde su historial.
     */
    private function close(TimeEntry $entry, Carbon $closeAt): bool
    {
        return DB::transaction(function () use ($entry, $closeAt) {
            // El turno se seleccionó fuera de la transacción: si el trabajador ha
            // fichado la salida mientras tanto, el cron NO puede pisarle la hora real.
            $fresh = TimeEntry::query()->lockForUpdate()->find($entry->id);

            if ($fresh === null || ! $fresh->isOpen()) {
                return false;
            }

            $entry = $fresh;
            $entry->update([
                'clock_out' => $closeAt,
                'closed_automatically' => true,
            ]);

            TimeEntryIncident::create([
                'time_entry_id' => $entry->id,
                'user_id' => $entry->user_id,
                'created_by' => null,
                'action' => TimeEntryIncident::ACTION_EDIT,
                'status' => TimeEntryIncident::STATUS_APPROVED,
                'resolved_at' => now(),
                'reason' => __('app.entries.auto_close_reason'),
                'old_clock_in' => $entry->clock_in,
                'old_clock_out' => null,
                'new_clock_in' => $entry->clock_in,
                'new_clock_out' => $closeAt,
            ]);

            return true;
        });
    }

    /**
     * Finaliza pausas "colgadas": si el último fichaje de un trabajador es una
     * pausa (nunca reanudó ni finalizó) y ya pasó su hora de cierre / fin de
     * horario, se reetiqueta como fin de jornada (los tiempos no se tocan).
     */
    private function finalizeHangingBreaks(Carbon $now): int
    {
        $finalized = 0;

        $latestPerUser = TimeEntry::query()
            ->where('clock_in', '>=', $now->copy()->subDays(2)->startOfDay())
            ->with('user')
            ->orderByDesc('clock_in')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($entries) => $entries->first());

        foreach ($latestPerUser as $entry) {
            if (! $entry->isBreak() || $entry->clock_out === null || $entry->user === null) {
                continue;
            }

            $closeAt = $this->breakClosingTime($entry);

            if ($closeAt !== null && $closeAt->lte($now)) {
                $entry->update(['end_reason' => TimeEntry::END_SHIFT]);
                $finalized++;
            }
        }

        return $finalized;
    }

    /**
     * Momento en que una pausa colgada se da por finalizada: la hora de cierre
     * del día del trabajador. null si no tiene hora de cierre configurada.
     */
    private function breakClosingTime(TimeEntry $entry): ?Carbon
    {
        if (! ($time = $entry->user->effectiveAutoCloseTime())) {
            return null;
        }

        $candidate = $entry->clock_in->copy()->setTimeFromTimeString($time);

        // Turno iniciado después de la hora de cierre → finaliza al día siguiente
        if ($candidate->lte($entry->clock_in)) {
            $candidate->addDay();
        }

        return $candidate;
    }

    /**
     * Momento de cierre del turno (el más temprano de las reglas aplicables),
     * o null si todavía no procede cerrarlo.
     *
     * La config del trabajador prevalece sobre la genérica de empresa.
     */
    private function closingTimeFor(TimeEntry $entry, bool $byTime, bool $byDuration, Carbon $now): ?Carbon
    {
        $candidates = [];

        if ($byTime && ($time = $entry->user->effectiveAutoCloseTime())) {
            $candidate = $entry->clock_in->copy()->setTimeFromTimeString($time);

            // Turno iniciado después de la hora de cierre → cierra al día siguiente
            if ($candidate->lte($entry->clock_in)) {
                $candidate->addDay();
            }

            $candidates[] = $candidate;
        }

        if ($byDuration && ($maxMinutes = $entry->user->effectiveMaxShiftDuration())) {
            // El tope es de la JORNADA, no de este segmento: se descuenta lo ya
            // trabajado antes de la pausa. Midiéndolo por segmento, cada pausa
            // reiniciaba el contador y el auto-cierre regalaba un ciclo entero.
            [, $workedBefore] = $entry->sessionContext();
            $remaining = max(0, $maxMinutes * 60 - $workedBefore);

            $candidates[] = $entry->clock_in->copy()->addSeconds($remaining);
        }

        $due = array_filter($candidates, fn (Carbon $candidate) => $candidate->lte($now));

        return $due === [] ? null : min($due);
    }
}
