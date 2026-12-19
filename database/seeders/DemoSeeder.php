<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\HoursAdjustment;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de demostración: una plantilla de trabajadores con histórico realista de
 * los últimos 12 meses (jornadas ≈ contrato, saltando festivos/vacaciones/bajas)
 * para que la bolsa de horas y los informes cuadren. En local siembra también la
 * actividad de hoy; en la demo pública la va creando `demo:tick` a lo largo del día.
 *
 * Solo en local o con APP_DEMO. Idempotente: los trabajadores se identifican por NIF.
 */
class DemoSeeder extends Seeder
{
    /** Nombres para la plantilla de demo. */
    private const NAMES = [
        'Lucía Fernández', 'Marc Soler', 'Paula Giménez', 'Javier Ortega',
        'Nerea Castro', 'Diego Romero', 'Carla Navarro', 'Hugo Molina',
        'Sara Iglesias', 'Adrián Vidal', 'Elena Márquez', 'Rubén Torres',
        'Alba Sanchís', 'Iván Prieto', 'Marta Delgado', 'Sergio Campos',
        'Noelia Ferrer', 'Álvaro Ríos',
    ];

    public function run(): void
    {
        // El trabajador canónico de pruebas (credenciales conocidas y usadas en docs).
        $demo = User::query()->updateOrCreate(
            ['nif' => '12345678Z'],
            [
                'name' => 'Worker',
                'pin' => '1234',
                'role' => User::ROLE_USER,
                'active' => true,
                'contract_hours' => 40,
                'contract_period' => 'week',
                'max_shift_duration' => 480,
                // Saldo inicial de ejemplo para lucir el campo de la bolsa de horas.
                'balance_opening' => 6,
            ],
        );

        $workers = collect([$demo]);

        foreach (self::NAMES as $i => $name) {
            $workers->push(User::query()->updateOrCreate(
                ['nif' => Demo::nif(20_000_001 + $i)],
                $this->contractFor($i) + [
                    'name' => $name,
                    'pin' => '1234',
                    'role' => User::ROLE_USER,
                    'active' => true,
                    'max_shift_duration' => $i % 3 === 0 ? 480 : null,
                    'auto_close_time' => $i % 4 === 0 ? '20:00' : null,
                ],
            ));
        }

        // Un par de trabajadores inactivos (histórico conservado, no fichan).
        User::query()->updateOrCreate(
            ['nif' => Demo::nif(20_000_901)],
            ['name' => 'Cristina Bravo', 'pin' => '1234', 'role' => User::ROLE_USER, 'active' => false],
        );
        User::query()->updateOrCreate(
            ['nif' => Demo::nif(20_000_902)],
            ['name' => 'Óscar Peña', 'pin' => '1234', 'role' => User::ROLE_USER, 'active' => false],
        );

        // Empezamos de cero con los fichajes de la plantilla de demo.
        TimeEntry::query()->whereIn('user_id', $workers->pluck('id'))->delete();

        // Las ausencias primero: el histórico salta esos días (no se ficha en
        // festivos/vacaciones/bajas), así trabajado ≈ objetivo y el saldo cuadra.
        $fullDayAbsences = $this->seedAbsences($workers);
        $this->seedHistory($workers, $fullDayAbsences);
        $this->seedAdjustments($workers);
        $this->seedIncidents($workers);

        if (Demo::enabled()) {
            $this->seedCompany();
        } else {
            $this->seedToday($workers);
        }
    }

    /**
     * Solicitudes de corrección de ejemplo: pendientes para que el admin las resuelva,
     * y aprobadas o rechazadas para que se vea el historial. Las aprobadas dejan el
     * fichaje cambiado, como si las hubiera aprobado el admin.
     *
     * @param  Collection<int, User>  $workers
     */
    private function seedIncidents($workers): void
    {
        TimeEntryIncident::query()->whereIn('user_id', $workers->pluck('id'))->delete();

        $admin = User::query()->where('email', AdminSeeder::ADMIN_EMAIL)->value('id');

        $requests = [
            [0, 'edit', TimeEntry::END_BREAK, 1, TimeEntryIncident::STATUS_PENDING, 'Llegué antes, pero el móvil no tenía cobertura y fiché más tarde.'],
            [0, 'saturday', null, 0, TimeEntryIncident::STATUS_PENDING, 'Vine el sábado por la mañana a hacer inventario y no fiché.'],
            [0, 'stay', TimeEntry::END_SHIFT, 12, TimeEntryIncident::STATUS_APPROVED, 'Me quedé a cerrar con un cliente y se me olvidó fichar la salida.'],
            [0, 'delete', TimeEntry::END_BREAK, 25, TimeEntryIncident::STATUS_REJECTED, 'Creo que este fichaje está duplicado.'],
            [2, 'edit', TimeEntry::END_BREAK, 0, TimeEntryIncident::STATUS_PENDING, 'Fiché la entrada al llegar al aparcamiento, no en la oficina.'],
            [4, 'stay', TimeEntry::END_SHIFT, 2, TimeEntryIncident::STATUS_PENDING, 'Salí más tarde por una reunión que se alargó.'],
            [7, 'saturday', null, 0, TimeEntryIncident::STATUS_APPROVED, 'Turno extra del sábado para la entrega del pedido.'],
            [10, 'stay', TimeEntry::END_SHIFT, 8, TimeEntryIncident::STATUS_REJECTED, 'Me quedé media hora más acabando el informe.'],
            [13, 'delete', TimeEntry::END_BREAK, 3, TimeEntryIncident::STATUS_PENDING, 'Fiché por error desde el móvil de un compañero.'],
        ];

        foreach ($requests as [$index, $kind, $reason, $skip, $status, $text]) {
            $worker = $workers->get($index);

            if ($kind === 'saturday') {
                $day = $this->freeSaturday($worker);

                if ($day === null) {
                    continue;
                }

                $newIn = $day->copy()->setTime(9, 0);
                $newOut = $day->copy()->setTime(13, 0);
                $entry = $status === TimeEntryIncident::STATUS_APPROVED
                    ? TimeEntry::query()->create(['user_id' => $worker->id, 'clock_in' => $newIn, 'clock_out' => $newOut, 'end_reason' => TimeEntry::END_SHIFT, 'edited_by' => $admin])
                    : null;

                $this->incident($worker, $entry, TimeEntryIncident::ACTION_CREATE, $status, $text, null, null, $newIn, $newOut, $admin, $day);

                continue;
            }

            $entry = $worker->timeEntries()
                ->where('end_reason', $reason)
                ->whereDate('clock_in', '<', today())
                ->orderByDesc('clock_in')
                ->skip($skip)
                ->first();

            if ($entry === null) {
                continue;
            }

            $oldIn = $entry->clock_in->copy();
            $oldOut = $entry->clock_out?->copy();

            [$action, $newIn, $newOut] = match ($kind) {
                'edit' => [TimeEntryIncident::ACTION_EDIT, $oldIn->copy()->subMinutes(20), $oldOut],
                'stay' => [TimeEntryIncident::ACTION_EDIT, $oldIn, $oldOut?->copy()->addMinutes(35)],
                default => [TimeEntryIncident::ACTION_DELETE, null, null],
            };

            if ($status === TimeEntryIncident::STATUS_APPROVED) {
                $entry->update(['clock_in' => $newIn, 'clock_out' => $newOut, 'edited_by' => $admin]);
            }

            $this->incident($worker, $entry, $action, $status, $text, $oldIn, $oldOut, $newIn, $newOut, $admin, $oldIn);
        }
    }

    private function incident(User $worker, ?TimeEntry $entry, string $action, string $status, string $reason, ?Carbon $oldIn, ?Carbon $oldOut, ?Carbon $newIn, ?Carbon $newOut, ?int $admin, Carbon $day): void
    {
        $requested = $day->copy()->addDay()->setTime(mt_rand(8, 18), mt_rand(0, 59))->min(now());
        $resolved = $status === TimeEntryIncident::STATUS_PENDING ? null : $requested->copy()->addHours(mt_rand(2, 30))->min(now());

        $incident = new TimeEntryIncident([
            'time_entry_id' => $entry?->id,
            'user_id' => $worker->id,
            'created_by' => $worker->id,
            'action' => $action,
            'status' => $status,
            'resolved_by' => $resolved ? $admin : null,
            'resolved_at' => $resolved,
            'reason' => $reason,
            'old_clock_in' => $oldIn,
            'old_clock_out' => $oldOut,
            'new_clock_in' => $newIn,
            'new_clock_out' => $newOut,
        ]);
        $incident->created_at = $requested;
        $incident->updated_at = $resolved ?? $requested;
        $incident->save();
    }

    /** El sábado más reciente sin fichajes ni ausencias de ese trabajador. */
    private function freeSaturday(User $worker): ?Carbon
    {
        $day = today()->previous(Carbon::SATURDAY);

        for ($i = 0; $i < 8; $i++, $day->subWeek()) {
            $busy = $worker->timeEntries()->whereDate('clock_in', $day)->exists()
                || Absence::query()
                    ->where(fn ($query) => $query->where('user_id', $worker->id)->orWhereNull('user_id'))
                    ->whereDate('start_date', '<=', $day)
                    ->whereDate('end_date', '>=', $day)
                    ->exists();

            if (! $busy) {
                return $day->copy();
            }
        }

        return null;
    }

    /** Primer día del histórico: el mismo día de hace 12 meses, desde principio de mes. */
    private function windowStart(): Carbon
    {
        return today()->subMonths(12)->startOfMonth();
    }

    /** La fecha más reciente ya pasada con ese mes y día (para los ejemplos con fecha fija). */
    private function lastPast(string $monthDay): string
    {
        $date = Carbon::parse(today()->year.'-'.$monthDay);

        return ($date->isFuture() ? $date->subYear() : $date)->toDateString();
    }

    /** Ficha de empresa inventada, para que los informes de la demo salgan completos. */
    private function seedCompany(): void
    {
        Setting::set('company_name', 'Empresa Demo S.L.');
        Setting::set('company_cif', 'B00000000');
        Setting::set('company_address', 'Calle Mayor 1, 46001 Valencia');
    }

    /**
     * Libro de ajustes de la bolsa: solo lo que se registra A MANO (pagar horas o
     * corregir el saldo). Las libranzas no van aquí: son ausencias de compensación
     * y su gasto se deriva de ellas, no se guarda.
     *
     * @param  Collection<int, User>  $workers
     */
    private function seedAdjustments($workers): void
    {
        $ids = $workers->pluck('id');
        HoursAdjustment::query()->whereIn('user_id', $ids)->delete();

        // «Worker» (superávit): se le pagan 4 h de la bolsa.
        HoursAdjustment::query()->create([
            'user_id' => $workers->first()->id,
            'date' => $this->lastPast('06-30'),
            'hours' => -4,
            'kind' => HoursAdjustment::KIND_PAID,
            'reason' => 'Compensación pagada en nómina de junio',
        ]);

        // Y una corrección manual en otro, para que se vean los dos tipos.
        if ($workers->count() > 3) {
            HoursAdjustment::query()->create([
                'user_id' => $workers->get(3)->id,
                'date' => $this->lastPast('05-15'),
                'hours' => 2.5,
                'kind' => HoursAdjustment::KIND_MANUAL,
                'reason' => 'Ajuste por fichajes no registrados en la mudanza de oficina',
            ]);
        }
    }

    /**
     * Ausencias de demo de cada año que toca el histórico: festivos (nacionales/regional) para toda
     * la plantilla y vacaciones (personales o de empresa) por trabajador, con sus
     * subtipos, para que el calendario de vacaciones tenga contenido.
     *
     * Devuelve, por trabajador, los rangos de ausencia de día completo (festivos,
     * vacaciones y bajas) para que el histórico no fiche esos días.
     *
     * @param  \Illuminate\Support\Collection<int, User>  $workers
     * @return array<int, list<array{from: string, to: string}>>
     */
    private function seedAbsences($workers): array
    {
        $workers = $workers->values();
        Absence::query()->whereIn('user_id', $workers->pluck('id'))->delete();

        $now = now();
        $start = $this->windowStart()->toDateString();
        $fullDay = [];
        $rows = [];

        $add = function (int $userId, string $type, ?string $subtype, string $from, string $to) use (&$rows, &$fullDay, $start, $now) {
            if ($to < $start) {
                return;
            }

            $rows[] = $this->absenceRow($userId, $type, $subtype, $from, $to, $now);
            $fullDay[$userId][] = ['from' => $from, 'to' => $to];
        };

        foreach (range((int) substr($start, 0, 4), today()->year) as $year) {
            // Festivos que aplican a todos (una fila por trabajador, como el fan-out real).
            $holidays = [
                [Absence::SUBTYPE_NATIONAL, "$year-01-01"],
                [Absence::SUBTYPE_NATIONAL, "$year-01-06"],
                [Absence::SUBTYPE_NATIONAL, "$year-05-01"],
                [Absence::SUBTYPE_NATIONAL, "$year-08-15"],
                [Absence::SUBTYPE_NATIONAL, "$year-10-12"],
                [Absence::SUBTYPE_NATIONAL, "$year-12-06"],
                [Absence::SUBTYPE_NATIONAL, "$year-12-25"],
                [Absence::SUBTYPE_REGIONAL, "$year-10-09"],
            ];

            foreach ($workers as $i => $worker) {
                foreach ($holidays as [$subtype, $date]) {
                    $add($worker->id, Absence::TYPE_HOLIDAY, $subtype, $date, $date);
                }

                // Vacaciones: personales (verano) para unos, de empresa (Navidad) para otros.
                if ($i % 3 === 0) {
                    $add($worker->id, Absence::TYPE_VACATION, Absence::SUBTYPE_PERSONAL, "$year-08-03", "$year-08-14");
                } elseif ($i % 3 === 1) {
                    $add($worker->id, Absence::TYPE_VACATION, Absence::SUBTYPE_COMPANY, "$year-12-26", "$year-12-31");
                }

                // Alguna ausencia: una baja de varios días o un permiso de un día completo.
                if ($i % 4 === 2) {
                    $add($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_SICK, "$year-03-09", "$year-03-13");
                } elseif ($i % 4 === 3) {
                    $add($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_PERMIT, "$year-06-15", "$year-06-15");
                }

                // «Worker» (superávit): libranza a cuenta de la bolsa.
                if ($i === 0) {
                    $add($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_COMPENSATION, "$year-06-23", "$year-06-23");
                }
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Absence::query()->insert($chunk);
        }

        return $fullDay;
    }

    /**
     * Histórico de los últimos 12 meses (hasta ayer): cada día que le toca trabajar
     * SEGÚN SU PATRÓN y que no sea festivo/vacaciones/baja, una jornada ≈ contrato
     * diario (partida con pausa, o continua si es a tiempo parcial), con ruido y un
     * pequeño sesgo por trabajador para que la bolsa muestre superávit/déficit realistas.
     *
     * @param  Collection<int, User>  $workers
     * @param  array<int, list<array{from: string, to: string}>>  $fullDayAbsences
     */
    private function seedHistory($workers, array $fullDayAbsences): void
    {
        $rows = [];
        $start = $this->windowStart();
        $end = today()->subDay();

        foreach ($workers->values() as $i => $worker) {
            // Objetivo diario = contrato semanal / días que trabaja (min). Sesgo fijo por trabajador.
            $dailyTarget = (int) round(((float) ($worker->contract_hours ?? 40)) / $worker->effectiveDaysPerWeek() * 60);
            $bias = $this->dailyBias($i);
            $absent = $fullDayAbsences[$worker->id] ?? [];
            $pattern = $worker->effectiveWorkingDays();
            $perWeek = $worker->effectiveDaysPerWeek();
            $weekShifts = [];

            for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
                if ($pattern !== null) {
                    if (! in_array(strtolower($cursor->format('l')), $pattern, true)) {
                        continue;
                    }
                } else {
                    // Rotativo: le tocan $perWeek turnos por semana, caigan donde caigan.
                    // El cupo se consume ANTES de mirar las ausencias, porque un festivo
                    // o un día de vacaciones también era un día que le tocaba; si no,
                    // recuperaría el turno en fin de semana y ficharía durante su propia
                    // baja o sus vacaciones.
                    $week = $cursor->format('o-W');
                    if (($weekShifts[$week] ?? 0) >= $perWeek) {
                        continue;
                    }
                    $weekShifts[$week] = ($weekShifts[$week] ?? 0) + 1;
                }

                if ($this->isAbsentDay($cursor->toDateString(), $absent)) {
                    continue;
                }

                $minutes = max(120, $dailyTarget + $bias + mt_rand(-20, 20));
                $begin = $cursor->copy()->setTime(8, 0)->addMinutes(mt_rand(-20, 45));

                if ($minutes >= 360) {
                    // Jornada partida: mañana (cierra por pausa) + tarde (fin de jornada).
                    $morning = (int) round($minutes * mt_rand(52, 56) / 100);
                    $morningEnd = $begin->copy()->addMinutes($morning);
                    $afternoon = $morningEnd->copy()->addMinutes(mt_rand(30, 75));
                    $rows[] = $this->row($worker->id, $begin, $morningEnd, TimeEntry::END_BREAK);
                    $rows[] = $this->row($worker->id, $afternoon, $afternoon->copy()->addMinutes($minutes - $morning), TimeEntry::END_SHIFT);
                } else {
                    // Jornada continua (a tiempo parcial).
                    $rows[] = $this->row($worker->id, $begin, $begin->copy()->addMinutes($minutes), TimeEntry::END_SHIFT);
                }
            }

            // Insertamos por trabajador para no acumular decenas de miles de filas en memoria.
            foreach (array_chunk($rows, 500) as $chunk) {
                TimeEntry::query()->insert($chunk);
            }
            $rows = [];
        }
    }

    /**
     * Contrato y patrón de trabajo de cada trabajador de demo. La mayoría son L–V
     * (heredan el patrón genérico de la empresa), pero unos cuantos tienen jornadas
     * atípicas para que se vea que el objetivo y las ausencias las respetan.
     *
     * @return array<string, mixed>
     */
    private function contractFor(int $index): array
    {
        $pattern = match (true) {
            // Comercio: martes a sábado, libra domingo y lunes.
            $index === 2 => ['working_days' => ['tuesday', 'wednesday', 'thursday', 'friday', 'saturday']],
            // Jornada comprimida: 40 h en 4 días → jornadas de 10 h.
            $index === 6 => ['working_days' => ['monday', 'tuesday', 'wednesday', 'thursday']],
            // Turno rotativo: 5 días a la semana, pero distintos cada semana.
            $index === 8 => ['working_days_per_week' => 5],
            // Parcial de 3 días: 24 h en lunes, miércoles y viernes → 8 h por jornada.
            $index === 11 => ['contract_hours' => 24, 'working_days' => ['monday', 'wednesday', 'friday']],
            // Media jornada L–V.
            $index % 5 === 0 => ['contract_hours' => 20],
            default => [],
        };

        return $pattern + [
            'contract_hours' => 40,
            'contract_period' => 'week',
            'working_days' => null,
            'working_days_per_week' => null,
        ];
    }

    /** Sesgo diario (min) por trabajador para variar el saldo de la bolsa en la demo. */
    private function dailyBias(int $index): int
    {
        return match (true) {
            $index === 0 => 12,        // «Worker»: superávit claro (para demostrar compensación)
            $index % 7 === 1 => -11,   // algún déficit
            $index % 7 === 3 => 9,     // algún superávit
            default => 0,              // el resto cumple (saldo ≈ 0 ± ruido)
        };
    }

    /** ¿La fecha cae en algún rango de ausencia de día completo? */
    private function isAbsentDay(string $date, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if ($date >= $range['from'] && $date <= $range['to']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Actividad de hoy: turnos abiertos ahora, alguno que supera su duración
     * máxima, jornadas ya cerradas y trabajadores sin fichar.
     *
     * @param  Collection<int, User>  $workers
     */
    private function seedToday($workers): void
    {
        $workers = $workers->values();

        foreach ($workers as $i => $worker) {
            if ($i < 2) {
                // Supera duración máxima: turno abierto iniciado anoche.
                TimeEntry::query()->create([
                    'user_id' => $worker->id,
                    'clock_in' => now()->copy()->subHours(mt_rand(11, 14)),
                    ...$this->located($worker->id),
                ]);
            } elseif ($i < 9) {
                // Turno abierto normal iniciado esta mañana.
                TimeEntry::query()->create([
                    'user_id' => $worker->id,
                    'clock_in' => now()->copy()->subMinutes(mt_rand(45, 240)),
                    ...$this->located($worker->id),
                ]);
            } elseif ($i < 15) {
                // Jornada de hoy ya cerrada: la mitad en pausa (reanudará), la mitad finalizada.
                $out = now()->copy()->subMinutes(mt_rand(15, 180));
                TimeEntry::query()->create([
                    'user_id' => $worker->id,
                    'clock_in' => $out->copy()->subMinutes(mt_rand(360, 480)),
                    'clock_out' => $out,
                    'end_reason' => $i % 2 === 0 ? TimeEntry::END_BREAK : TimeEntry::END_SHIFT,
                ]);
            }
            // El resto no ficha hoy (cuentan como "sin fichar").
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $userId, Carbon $in, Carbon $out, string $endReason): array
    {
        // Solo se geolocalizan los últimos 30 días: sembrar el año entero llenaría el
        // mapa de puntos sin aportar nada a la demo.
        $located = $in->gte(today()->subDays(30));

        return [
            'user_id' => $userId,
            'clock_in' => $in,
            'clock_out' => $out,
            'end_reason' => $endReason,
            ...$this->located($located ? $userId : null),
            ...$this->located($located ? $userId : null, 'clock_out_'),
            'created_at' => $out,
            'updated_at' => $out,
        ];
    }

    /** @return array<string, float|null> */
    private function located(?int $userId, string $prefix = ''): array
    {
        [$lat, $lng] = $userId !== null ? Demo::coords($userId) : [null, null];

        return [$prefix.'latitude' => $lat, $prefix.'longitude' => $lng];
    }

    /**
     * @return array<string, mixed>
     */
    private function absenceRow(int $userId, string $type, ?string $subtype, string $from, string $to, Carbon $now, ?string $startTime = null, ?string $endTime = null): array
    {
        return [
            'user_id' => $userId,
            'type' => $type,
            'subtype' => $subtype,
            'start_date' => $from,
            'end_date' => $to,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
