<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\HoursAdjustment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Bolsa de horas de un trabajador: saldo acumulado (trabajado − objetivo) desde
 * su fecha de corte, más el saldo inicial de esa fecha. Se apoya en WorkerReport
 * para que el número cuadre 1:1 con los informes.
 *
 * Jurídicamente es el saldo de la distribución irregular de jornada (art. 34.2 ET),
 * distinto de las horas extraordinarias del año (tope legal 80 h, art. 35.2 ET),
 * que se exponen aparte vía WorkerReport::annualOvertime().
 */
class HoursBalance
{
    public Carbon $on;

    public Carbon $since;

    public float $opening;

    /**
     * Último día COMPLETO que devenga saldo: la jornada en curso queda fuera (su
     * objetivo contaría entero mientras el turno abierto no suma, deprimiendo el
     * saldo todo el día). El saldo es «a cierre de» esta fecha.
     */
    public Carbon $accrualEnd;

    /** ¿Hay algún día completo entre el corte y hoy? (si el corte es hoy, aún no). */
    public bool $hasAccrual;

    /** Extracto del rango [since, accrualEnd]: trabajado, objetivo, ausencias, diferencia. */
    public WorkerReport $report;

    /** @var Collection<int, HoursAdjustment> Ajustes/liquidaciones del rango [since, on]. */
    public Collection $adjustments;

    /** @var Collection<int, Absence>|null Ausencias de la ventana, cargadas una sola vez. */
    private ?Collection $absences = null;

    public function __construct(public User $worker, ?Carbon $on = null)
    {
        $this->on = $on ? $on->copy() : now();

        // Sin fecha de corte definida, se cuenta desde el inicio del año en curso.
        $since = $worker->balance_since ? $worker->balance_since->copy() : $this->on->copy()->startOfYear();
        $this->since = $since->gt($this->on) ? $this->on->copy() : $since;

        $this->opening = (float) ($worker->balance_opening ?? 0);

        $end = $this->on->isToday() ? $this->on->copy()->subDay() : $this->on->copy();
        $this->hasAccrual = $end->gte($this->since);
        $this->accrualEnd = $this->hasAccrual ? $end : $this->since->copy();

        $this->report = new WorkerReport($worker, $this->since, $this->accrualEnd);

        $this->adjustments = HoursAdjustment::query()
            ->where('user_id', $worker->id)
            ->whereBetween('date', [$this->since->toDateString(), $this->on->toDateString()])
            ->orderBy('date')
            ->get();
    }

    /** Suma de los ajustes/liquidaciones del período (horas ±, normalmente restan). */
    public function adjustmentsTotal(): float
    {
        return round((float) $this->adjustments->sum(fn (HoursAdjustment $a) => (float) $a->hours), 2);
    }

    /** Diferencia de los días completos (trabajado − objetivo); null si no hay contrato. */
    public function periodDifference(): ?float
    {
        $difference = $this->report->differenceHours();

        if ($difference === null) {
            return null; // sin contrato no hay bolsa
        }

        // Corte de hoy: todavía no hay ningún día completo que devengue.
        return $this->hasAccrual ? $difference : 0.0;
    }

    /**
     * Horas gastadas en compensaciones (ausencias de subtipo «compensación») dentro de la ventana.
     *
     * No se guardan en ningún sitio: se derivan de las propias ausencias con el mismo
     * cálculo que excusa el objetivo. Por eso la ausencia deja el día neutro (trabajado
     * 0 − objetivo 0) y es ESTA cifra la que baja el saldo, una sola vez.
     */
    public function compensationHours(): float
    {
        return $this->hasAccrual ? $this->report->compensationHours : 0.0;
    }

    /**
     * Ausencias que rebajan el objetivo dentro de la ventana devengada. Van completas:
     * el informe solo carga las columnas del cálculo, y aquí hace falta tipo y nota.
     *
     * @return Collection<int, Absence>
     */
    public function absences(): Collection
    {
        if (! $this->hasAccrual) {
            return collect();
        }

        return $this->absences ??= Absence::reducesTargetFor($this->worker->id, $this->since, $this->accrualEnd)
            ->orderBy('start_date')
            ->get();
    }

    /**
     * La parte de las ausencias que además gasta saldo.
     *
     * @return Collection<int, Absence>
     */
    public function compensations(): Collection
    {
        return $this->absences()->filter(fn (Absence $absence) => $absence->isCompensation())->values();
    }

    /** Horas de objetivo que excusa una ausencia concreta (desglose del total). */
    public function absenceHours(Absence $absence): float
    {
        return $this->report->absenceHours($absence);
    }

    /** Saldo total: inicial + diferencia − compensaciones + ajustes; null sin contrato. */
    public function total(): ?float
    {
        $diff = $this->periodDifference();

        return $diff === null
            ? null
            : round($this->opening + $diff - $this->compensationHours() + $this->adjustmentsTotal(), 2);
    }

    /**
     * Horas extra del año natural que cuentan para el tope legal de 80 h. Se mide al
     * mismo corte que el saldo (último día completo) para que ambos números cuadren.
     */
    public function annualOvertime(): float
    {
        return WorkerReport::annualOvertime($this->worker, $this->accrualEnd);
    }

    /** ¿El trabajador tiene contrato definido (si no, no hay bolsa)? */
    public function hasContract(): bool
    {
        return $this->periodDifference() !== null;
    }

    /** Formatea horas decimales con signo como ±H:MM (p. ej. "+6:30", "−3:15"). */
    public static function format(?float $hours): string
    {
        if ($hours === null) {
            return '—';
        }

        $sign = $hours < 0 ? '−' : '+';
        $minutes = (int) round(abs($hours) * 60);

        return sprintf('%s%d:%02d', $sign, intdiv($minutes, 60), $minutes % 60);
    }

    /** Formatea horas decimales sin signo como H:MM (para objetivo/ausencias). */
    public static function hm(?float $hours): string
    {
        if ($hours === null) {
            return '—';
        }

        $minutes = (int) round(abs($hours) * 60);

        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
