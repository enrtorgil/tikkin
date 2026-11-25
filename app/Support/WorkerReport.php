<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Extracto de fichajes de un trabajador en un período:
 * turnos cerrados, total trabajado y comparación con las horas de contrato.
 */
class WorkerReport
{
    /** Tope legal de jornada ordinaria semanal (h). */
    public const WEEKLY_CAP_HOURS = 40;

    /** Semanas de referencia al mes (52 al año / 12) para contratos mensuales. */
    private const AVG_WEEKS_PER_MONTH = 52 / 12;

    /** Tope legal de horas extraordinarias al AÑO (art. 35.2 ET). */
    public const ANNUAL_OVERTIME_CAP = 80;

    /** Plazo legal para compensar horas extra con descanso y que no computen (art. 35.2 ET). */
    public const REST_COMPENSATION_MONTHS = 4;

    public Collection $entries;

    public int $totalSeconds;

    public int $breakSeconds;

    /** Horas del rango descontadas por ausencias justificadas. */
    public float $absentHours;

    /**
     * Horas de objetivo excusadas POR LAS COMPENSACIONES (tiempo libre a cuenta de la
     * bolsa), es decir lo que gastan del saldo. Es un dato DERIVADO, nunca guardado:
     * se mide como el objetivo que excusan de más frente a no tenerlas, así que
     * cargo y excusa salen del mismo cálculo y no pueden descuadrar aunque cambie
     * el contrato, la fecha de corte o coincidan con un festivo.
     */
    public float $compensationHours;

    public ?float $expectedHours;

    public int $openEntriesCount;

    /** Horas trabajadas por semana ISO del rango ('oW' => horas). */
    public Collection $weeklyHours;

    public float $maxWeeklyHours;

    /** Alguna semana supera el tope legal de jornada ordinaria (40 h). */
    public bool $hasWeekOverCap;

    /**
     * Alguna semana supera las horas semanales de SU contrato. Es un aviso distinto
     * del legal: media jornada de 20 h que hace 39 h no llega a las 40 pero ha hecho
     * casi el doble de lo pactado, y sin esto no se veía en ninguna parte.
     */
    public bool $hasWeekOverContract;

    /** Horas semanales que le corresponden por contrato (jornada × días/semana). */
    public ?float $contractWeeklyHours;

    /** Hay fichajes reales que coinciden con una ausencia registrada (a revisar). */
    public bool $hasAbsenceConflict;

    /** @var Collection<int, Absence> Ausencias que reducen el objetivo del rango (una consulta). */
    private Collection $targetReducingAbsences;

    /** @var array<string, float> Horas de objetivo que aporta cada día del rango ('Y-m-d' => horas). */
    private array $targetPerDay;

    public function __construct(
        public User $worker,
        public Carbon $from,
        public Carbon $to,
    ) {
        // Solo turnos cerrados: un turno abierto no computa en un informe legal
        $this->entries = $worker->timeEntries()
            ->whereNotNull('clock_out')
            ->whereBetween('clock_in', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('clock_in')
            ->get();

        $this->openEntriesCount = $worker->timeEntries()
            ->whereNull('clock_out')
            ->whereBetween('clock_in', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->count();

        $this->totalSeconds = (int) $this->entries->sum(fn ($entry) => $entry->durationInSeconds());
        $this->breakSeconds = $this->calculateBreakSeconds();
        $this->targetPerDay = $this->buildTargetPerDay();
        $this->targetReducingAbsences = $this->fetchTargetReducingAbsences();
        $this->absentHours = $this->calculateAbsentHours($this->targetReducingAbsences);
        $this->compensationHours = round($this->absentHours - $this->calculateAbsentHours(
            $this->targetReducingAbsences->reject(fn (Absence $absence) => $absence->isCompensation()),
        ), 2);
        $this->hasAbsenceConflict = $this->detectAbsenceConflict();
        $this->expectedHours = $this->calculateExpectedHours();

        // Horas por semana ISO (para el tope de 40 h/semana). Cada turno se imputa
        // a la semana de su clock_in (día de inicio), también los nocturnos.
        $this->weeklyHours = $this->entries
            ->groupBy(fn ($entry) => $entry->clock_in->format('o-W'))
            ->map(fn ($week) => round($week->sum(fn ($entry) => $entry->durationInSeconds()) / 3600, 2));

        $this->maxWeeklyHours = (float) ($this->weeklyHours->max() ?? 0);
        $this->hasWeekOverCap = $this->maxWeeklyHours > self::WEEKLY_CAP_HOURS;

        $daily = $this->dailyTarget();
        $this->contractWeeklyHours = $daily === null
            ? null
            : round($daily * $worker->effectiveDaysPerWeek(), 2);

        // Solo se avisa si además NO supera ya el tope legal: si lo supera, ese aviso
        // (más grave) manda y no tiene sentido dar los dos a la vez.
        $this->hasWeekOverContract = $this->contractWeeklyHours !== null
            && ! $this->hasWeekOverCap
            && $this->maxWeeklyHours > $this->contractWeeklyHours;
    }

    /**
     * El período día a día: cada fecha con sus turnos, su pausa, lo trabajado y las
     * ausencias que le caen. Solo salen los días con algo que contar, para que un
     * informe mensual no arrastre las filas vacías de fines de semana y festivos.
     *
     * Los turnos se imputan al día de su `clock_in`, igual que en el resto del
     * informe, así que un nocturno cuenta entero en el día en que empezó.
     *
     * @return list<array<string, mixed>>
     */
    public function days(): array
    {
        $byDay = $this->entries->groupBy(fn (TimeEntry $entry) => $entry->clock_in->toDateString());
        $absences = $this->absencesByDay();

        $dates = collect($byDay->keys())->merge(array_keys($absences))->unique()->sort()->values();

        return $dates->map(function (string $date) use ($byDay, $absences) {
            $segments = $byDay->get($date, collect())->values();

            return [
                'date' => Carbon::parse($date),
                'segments' => $segments,
                'workedSeconds' => (int) $segments->sum(fn (TimeEntry $entry) => $entry->durationInSeconds()),
                'breakSeconds' => $this->gapSeconds($segments),
                'absences' => $absences[$date] ?? [],
            ];
        })->all();
    }

    /**
     * Turnos que empezaron ANTES del rango y siguen dentro de él.
     *
     * Sus horas computan en el período donde arrancaron (un turno no se parte a las
     * 00:00), así que no se suman aquí. Pero callarlos hacía que un informe dijera
     * «sin fichajes» de días en los que el registro dice que se estuvo trabajando.
     *
     * @return Collection<int, TimeEntry>
     */
    public function carriedOverEntries(): Collection
    {
        return $this->worker->timeEntries()
            ->whereNotNull('clock_out')
            ->where('clock_in', '<', $this->from->copy()->startOfDay())
            ->where('clock_out', '>=', $this->from->copy()->startOfDay())
            ->orderBy('clock_in')
            ->get();
    }

    /**
     * Ausencias del rango indexadas por día ('Y-m-d' => list<Absence>). Una ausencia
     * de varios días se reparte en todos ellos para poder pintarla en su fecha.
     *
     * @return array<string, list<Absence>>
     */
    private function absencesByDay(): array
    {
        $absences = Absence::query()
            ->where(fn ($query) => $query->where('user_id', $this->worker->id)->orWhereNull('user_id'))
            ->where('start_date', '<=', $this->to->toDateString())
            ->where('end_date', '>=', $this->from->toDateString())
            ->orderBy('start_date')
            ->get();

        $byDay = [];

        foreach ($absences as $absence) {
            $day = $absence->start_date->copy()->max($this->from->copy()->startOfDay());
            $last = $absence->end_date->copy()->min($this->to->copy()->startOfDay());

            for (; $day->lte($last); $day->addDay()) {
                $byDay[$day->toDateString()][] = $absence;
            }
        }

        return $byDay;
    }

    /**
     * Pausas de un conjunto de turnos ya ordenado: los huecos entre ellos que no
     * llegan a separar jornadas.
     *
     * @param  Collection<int, TimeEntry>  $segments
     */
    private function gapSeconds(Collection $segments): int
    {
        $seconds = 0;
        $previous = null;

        foreach ($segments as $entry) {
            if ($previous?->clock_out !== null) {
                $gap = (int) $previous->clock_out->diffInSeconds($entry->clock_in, false);

                if ($gap > 0 && $gap < TimeEntry::SAME_SESSION_GAP_SECONDS) {
                    $seconds += $gap;
                }
            }

            $previous = $entry;
        }

        return $seconds;
    }

    /**
     * Nombre del mes si el rango es exactamente un mes natural, para el título del
     * informe. Null en cualquier otro rango.
     */
    public function monthLabel(): ?string
    {
        $isWholeMonth = $this->from->isSameDay($this->from->copy()->startOfMonth())
            && $this->to->isSameDay($this->from->copy()->endOfMonth());

        return $isWholeMonth ? $this->from->translatedFormat('F Y') : null;
    }

    /** Total de pausas (huecos entre turnos del mismo día) en formato HH:MM. */
    public function breakFormatted(): string
    {
        $minutes = intdiv($this->breakSeconds, 60);

        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function workedHours(): float
    {
        return round($this->totalSeconds / 3600, 2);
    }

    /** Total trabajado en formato HH:MM. */
    public function workedFormatted(): string
    {
        $minutes = intdiv($this->totalSeconds, 60);

        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** Diferencia con el contrato (positiva = horas extra, negativa = déficit). */
    public function differenceHours(): ?float
    {
        if ($this->expectedHours === null) {
            return null;
        }

        return round($this->workedHours() - $this->expectedHours, 2);
    }

    /**
     * Horas esperadas del período: el contrato prorrateado menos las horas de
     * ausencia justificada (una parcial descuenta solo su tramo; una de día
     * completo, el equivalente diario). No generan déficit ficticio en el saldo.
     */
    private function calculateExpectedHours(): ?float
    {
        $raw = $this->rawExpectedHours();

        return $raw === null ? null : round(max(0, $raw - $this->absentHours), 2);
    }

    /**
     * Horas que debe hacer el trabajador en UNA jornada, según su contrato.
     *
     * Es propiedad del CONTRATO, no del rango. Antes se prorrateaba por días
     * naturales (semana → horas × días/7) y eso hacía que el mismo día valiese
     * distinto según el rango desde el que se mirase (un lunes suelto, 40/7 = 5,71 h;
     * visto desde el año, 8,03 h). Con ello el saldo oscilaba dentro de la semana y
     * una ausencia excusaba una cantidad distinta según quién la midiera, lo que hacía
     * imposible cuadrar las compensaciones.
     *
     * El divisor es cuántos días trabaja a la semana, no un 5 fijo: 40 h en 4 días
     * son jornadas de 10 h, y un día de ausencia debe descontar 10, no 8.
     */
    public function dailyTarget(): ?float
    {
        if ($this->worker->contract_hours === null || $this->worker->contract_period === null) {
            return null;
        }

        $hours = (float) $this->worker->contract_hours;
        $perWeek = $this->worker->effectiveDaysPerWeek();

        return match ($this->worker->contract_period) {
            'day' => $hours,
            'week' => $hours / $perWeek,
            'month' => $hours / ($perWeek * self::AVG_WEEKS_PER_MONTH),
        };
    }

    /**
     * Horas de objetivo que aporta cada día del rango ('Y-m-d' => horas).
     *
     * Patrón fijo: la jornada completa en los días que trabaja, 0 en los demás.
     * Rotativo: no se sabe qué días le tocan, así que el contrato semanal se reparte
     * entre los 7 días naturales; sobre semanas completas suma exactamente igual.
     *
     * @return array<string, float>
     */
    private function buildTargetPerDay(): array
    {
        $daily = $this->dailyTarget();

        if ($daily === null) {
            return [];
        }

        $days = $this->worker->effectiveWorkingDays();
        $rotatingDaily = $daily * $this->worker->effectiveDaysPerWeek() / count(User::WEEKDAYS);

        $target = [];
        $cursor = $this->from->copy()->startOfDay();
        $end = $this->to->copy()->startOfDay();

        while ($cursor->lte($end)) {
            $target[$cursor->toDateString()] = $days === null
                ? $rotatingDaily
                : (in_array(strtolower($cursor->format('l')), $days, true) ? $daily : 0.0);

            $cursor->addDay();
        }

        return $target;
    }

    /** Contrato prorrateado al período, sin descontar ausencias. */
    public function rawExpectedHours(): ?float
    {
        return $this->dailyTarget() === null ? null : array_sum($this->targetPerDay);
    }

    /** Horas esperadas de un día laborable (base para descontar ausencias y compensaciones). */
    public function expectedPerWorkingDay(): float
    {
        return $this->dailyTarget() ?? 0.0;
    }

    /**
     * Horas de ausencia justificada del período: cada día cubierto por una ausencia
     * de día completo cuenta una jornada; una parcial (por horas) cuenta solo su
     * tramo, topado a la jornada del día.
     */
    /**
     * @param  Collection<int, Absence>  $absences
     */
    private function calculateAbsentHours(Collection $absences): float
    {
        if ($absences->isEmpty()) {
            return 0.0;
        }

        $perDay = $this->expectedPerWorkingDay();

        return $this->excusedHours(function (string $day) use ($perDay, $absences): float {
            $fullDay = false;
            $partial = 0.0;

            foreach ($absences as $absence) {
                if ($day < $absence->start_date->toDateString() || $day > $absence->end_date->toDateString()) {
                    continue;
                }
                if ($absence->isPartial()) {
                    $partial += $absence->partialHours(); // varias parciales del mismo día se suman
                } else {
                    $fullDay = true;
                }
            }

            return $fullDay ? $perDay : min($perDay, $partial);
        });
    }

    /**
     * Horas de objetivo que excusa UNA ausencia por sí sola. Desglosa el total con el
     * mismo cálculo que lo produce, así que la lista y la suma no pueden contradecirse.
     */
    public function absenceHours(Absence $absence): float
    {
        return round($this->calculateAbsentHours(collect([$absence])), 2);
    }

    /**
     * Horas de objetivo que excusaría una ausencia de día completo que cubriese
     * todo el rango. Es exactamente lo que gasta de la bolsa una compensación, así
     * que cargo y excusa salen del mismo cálculo y no pueden descuadrar.
     */
    public function fullDayAbsenceHours(): float
    {
        $perDay = $this->expectedPerWorkingDay();

        return $this->excusedHours(fn (): float => $perDay);
    }

    /**
     * Recorre el rango sumando lo que excusa cada día, con dos topes:
     *
     *   - Por día, solo en patrón fijo: un día que no trabaja no excusa nada.
     *     (En rotativo no aplica: cualquier día puede ser jornada suya.)
     *   - Por semana ISO: una ausencia nunca puede excusar más objetivo del que esa
     *     semana aporta al rango. Sin esto, unas vacaciones de lunes a domingo en
     *     patrón rotativo excusarían 7 jornadas cuando la semana solo exige N.
     *
     * @param  callable(string): float  $valueForDay  horas que excusa el día 'Y-m-d'
     */
    private function excusedHours(callable $valueForDay): float
    {
        if ($this->expectedPerWorkingDay() <= 0) {
            return 0.0;
        }

        $fixedPattern = ! $this->worker->hasRotatingPattern();
        $excused = [];
        $available = [];

        foreach ($this->targetPerDay as $day => $target) {
            $week = Carbon::parse($day)->format('o-W');
            $value = $valueForDay($day);

            $excused[$week] = ($excused[$week] ?? 0.0) + ($fixedPattern ? min($value, $target) : $value);
            $available[$week] = ($available[$week] ?? 0.0) + $target;
        }

        $hours = 0.0;

        foreach ($excused as $week => $value) {
            $hours += min($value, $available[$week]);
        }

        return $hours;
    }

    /** @return Collection<int, Absence> */
    private function fetchTargetReducingAbsences(): Collection
    {
        return Absence::reducesTargetFor($this->worker->id, $this->from, $this->to)
            ->get(['subtype', 'start_date', 'end_date', 'start_time', 'end_time']);
    }

    /**
     * ¿Hay fichajes reales que coinciden con una ausencia registrada? El fichaje
     * (lo realmente trabajado) manda para las horas; esto solo AVISA al admin de
     * la incoherencia para que la reconcilie. Día completo: cualquier fichaje que
     * toque el rango; parcial: solape real del tramo con el fichaje.
     *
     * Se comparan INSTANTES, no horas sueltas: comparando 'H:i' como texto, un turno
     * nocturno (22:00 → 06:00) daba inicio "22:00" > fin "06:00" y el solape salía al
     * revés, así que ni detectaba conflictos reales ni descartaba los falsos.
     */
    private function detectAbsenceConflict(): bool
    {
        if ($this->targetReducingAbsences->isEmpty() || $this->entries->isEmpty()) {
            return false;
        }

        foreach ($this->entries as $entry) {
            foreach ($this->targetReducingAbsences as $absence) {
                $from = $absence->start_date->copy()->startOfDay();
                $to = $absence->end_date->copy()->endOfDay();

                if ($absence->isPartial()) {
                    // Una parcial es de un solo día: su tramo horario real.
                    $day = $absence->start_date->toDateString();
                    $from = Carbon::parse($day.' '.substr((string) $absence->start_time, 0, 5));
                    $to = Carbon::parse($day.' '.substr((string) $absence->end_time, 0, 5));
                }

                if ($entry->clock_in->lt($to) && $from->lt($entry->clock_out ?? now())) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Horas extraordinarias del año natural hasta $on que COMPUTAN para el tope legal
     * de 80 h (art. 35.2 ET): el exceso sobre el objetivo menos las compensadas con
     * descanso EN PLAZO. Las pagadas (ajuste `paid`) sí computan, así que no se
     * descuentan aquí aunque bajen el saldo.
     */
    public static function annualOvertime(User $worker, Carbon $on): float
    {
        $yearStart = $on->copy()->startOfYear();
        $difference = (new self($worker, $yearStart, $on->copy()))->differenceHours();

        if ($difference === null) {
            return 0.0;
        }

        return max(0, round($difference - self::restCompensationInTime($worker, $yearStart, $on), 2));
    }

    /**
     * Horas compensadas con descanso que de verdad salen del tope legal: solo las
     * compensaciones disfrutadas dentro de los 4 meses siguientes a las horas que
     * compensan (art. 35.2 ET). Antes se descontaban todas, así que una compensación
     * en diciembre borraba del contador un exceso de enero que ya estaba fuera de
     * plazo y debía computar.
     *
     * Se empareja mes a mes contra el superávit más antiguo que siga en plazo.
     */
    private static function restCompensationInTime(User $worker, Carbon $from, Carbon $to): float
    {
        /** @var array<int, float> $pending índice de mes => superávit sin compensar */
        $pending = [];
        $inTime = 0.0;

        for ($cursor = $from->copy()->startOfMonth(); $cursor->lte($to); $cursor->addMonth()) {
            $monthStart = $cursor->lt($from) ? $from->copy() : $cursor->copy();
            $monthEnd = $cursor->copy()->endOfMonth();
            $report = new self($worker, $monthStart, $monthEnd->gt($to) ? $to->copy() : $monthEnd);

            $month = $cursor->year * 12 + $cursor->month;

            // Superávit real del mes: la diferencia ya viene inflada por las compensaciones
            // (excusan objetivo), así que se les resta para quedarse con lo trabajado de más.
            $surplus = ($report->differenceHours() ?? 0.0) - $report->compensationHours;

            if ($surplus > 0) {
                $pending[$month] = $surplus;
            }

            $remaining = $report->compensationHours;

            // $pending va en orden cronológico: se cancela primero lo más antiguo.
            foreach ($pending as $surplusMonth => $hours) {
                if ($remaining <= 0) {
                    break;
                }
                if ($month - $surplusMonth > self::REST_COMPENSATION_MONTHS) {
                    continue; // ese exceso ya venció: compensarlo ahora no lo saca del tope
                }

                $used = min($remaining, $hours);
                $inTime += $used;
                $remaining -= $used;
                $pending[$surplusMonth] -= $used;

                if ($pending[$surplusMonth] <= 0) {
                    unset($pending[$surplusMonth]);
                }
            }
        }

        return round($inTime, 2);
    }

    /**
     * Total de pausas: huecos entre turnos consecutivos de la misma sesión. Un
     * hueco < 6 h se considera pausa (aunque cruce medianoche); uno mayor separa
     * jornadas distintas y no cuenta como pausa. ($this->entries va ordenado.)
     */
    private function calculateBreakSeconds(): int
    {
        return $this->gapSeconds($this->entries);
    }
}
