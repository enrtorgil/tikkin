<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lo piden el admin (eligiendo trabajador) y el propio trabajador desde su
 * pantalla de fichaje, y tienen que producir el mismo documento.
 */
class AbsenceCalendar
{
    /** Prioridad de color cuando varias ausencias cubren el mismo día. */
    private const PRIORITY = [
        Absence::SUBTYPE_COMPANY => 4,
        Absence::SUBTYPE_REGIONAL => 3,
        Absence::SUBTYPE_NATIONAL => 2,
        Absence::SUBTYPE_PERSONAL => 1,
    ];

    public static function pdf(User $worker, int $year): Response
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();

        // Solo cuentan vacaciones y festivos; los de empresa pueden ser propios
        // (fan-out) o antiguos (user_id nulo, aplican a toda la plantilla).
        $absences = Absence::query()
            ->whereIn('type', [Absence::TYPE_VACATION, Absence::TYPE_HOLIDAY])
            ->where(fn ($query) => $query->where('user_id', $worker->id)->orWhereNull('user_id'))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->get();

        return Pdf::loadView('panel.absences.calendar-pdf', [
            'worker' => $worker,
            'year' => $year,
            'dayKeys' => self::expandToDays($absences, $start, $end),
            'colors' => Absence::CALENDAR_COLORS,
        ])->setPaper('A4', 'landscape')->stream('calendario-'.$year.'-'.$worker->id.'.pdf');
    }

    /**
     * Si varias ausencias cubren el mismo día gana la de mayor prioridad
     * (empresa > regional > nacional > personal).
     *
     * @param  Collection<int, Absence>  $absences
     * @return array<string, string>
     */
    private static function expandToDays(Collection $absences, Carbon $start, Carbon $end): array
    {
        $days = [];

        foreach ($absences as $absence) {
            $key = $absence->calendarKey();
            $from = $absence->start_date->greaterThan($start) ? $absence->start_date->copy() : $start->copy();
            $to = $absence->end_date->lessThan($end) ? $absence->end_date->copy() : $end->copy();

            for ($day = $from; $day->lte($to); $day->addDay()) {
                $slot = $day->format('Y-m-d');

                if (! isset($days[$slot]) || self::PRIORITY[$key] > self::PRIORITY[$days[$slot]]) {
                    $days[$slot] = $key;
                }
            }
        }

        return $days;
    }
}
