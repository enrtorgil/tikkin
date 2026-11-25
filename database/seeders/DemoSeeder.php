<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\HoursAdjustment;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Datos de demostración para desarrollo: una plantilla de trabajadores con
 * histórico realista de TODO el año en curso (jornadas ≈ contrato, saltando
 * festivos/vacaciones/bajas), turnos abiertos ahora mismo, alguno que supera su
 * duración máxima y actividad de hoy para comparar en el panel. El histórico anual
 * hace que la bolsa de horas y los informes cuadren (saldo ≈ 0 ± sesgo por trabajador).
 *
 * Solo se ejecuta en local. Idempotente: los trabajadores se identifican por NIF.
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

    /** Coordenadas de referencia (área de Valencia) para la geolocalización de demo. */
    private const LAT = 39.4699;

    private const LNG = -0.3763;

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
                ['nif' => $this->nif(20_000_001 + $i)],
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
            ['nif' => $this->nif(20_000_901)],
            ['name' => 'Cristina Bravo', 'pin' => '1234', 'role' => User::ROLE_USER, 'active' => false],
        );
        User::query()->updateOrCreate(
            ['nif' => $this->nif(20_000_902)],
            ['name' => 'Óscar Peña', 'pin' => '1234', 'role' => User::ROLE_USER, 'active' => false],
        );

        // Empezamos de cero con los fichajes de la plantilla de demo.
        TimeEntry::query()->whereIn('user_id', $workers->pluck('id'))->delete();

        // Las ausencias primero: el histórico salta esos días (no se ficha en
        // festivos/vacaciones/bajas), así trabajado ≈ objetivo y el saldo cuadra.
        $fullDayAbsences = $this->seedAbsences($workers);
        $this->seedHistory($workers, $fullDayAbsences);
        $this->seedToday($workers);
        $this->seedAdjustments($workers);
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

        $year = now()->year;

        // «Worker» (superávit): se le pagan 4 h de la bolsa.
        HoursAdjustment::query()->create([
            'user_id' => $workers->first()->id,
            'date' => "$year-06-30",
            'hours' => -4,
            'kind' => HoursAdjustment::KIND_PAID,
            'reason' => 'Compensación pagada en nómina de junio',
        ]);

        // Y una corrección manual en otro, para que se vean los dos tipos.
        if ($workers->count() > 3) {
            HoursAdjustment::query()->create([
                'user_id' => $workers->get(3)->id,
                'date' => "$year-05-15",
                'hours' => 2.5,
                'kind' => HoursAdjustment::KIND_MANUAL,
                'reason' => 'Ajuste por fichajes no registrados en la mudanza de oficina',
            ]);
        }
    }

    /**
     * Ausencias de demo del año en curso: festivos (nacionales/regional) para toda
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

        $year = now()->year;
        $now = now();
        $fullDay = [];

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

        $rows = [];

        foreach ($workers as $i => $worker) {
            foreach ($holidays as [$subtype, $date]) {
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_HOLIDAY, $subtype, $date, $date, $now);
                $fullDay[$worker->id][] = ['from' => $date, 'to' => $date];
            }

            // Vacaciones: personales (verano) para unos, de empresa (Navidad) para otros.
            if ($i % 3 === 0) {
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_VACATION, Absence::SUBTYPE_PERSONAL, "$year-08-03", "$year-08-14", $now);
                $fullDay[$worker->id][] = ['from' => "$year-08-03", 'to' => "$year-08-14"];
            } elseif ($i % 3 === 1) {
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_VACATION, Absence::SUBTYPE_COMPANY, "$year-12-26", "$year-12-31", $now);
                $fullDay[$worker->id][] = ['from' => "$year-12-26", 'to' => "$year-12-31"];
            }

            // Alguna ausencia (baja de varios días o permiso de una hora suelta).
            if ($i % 4 === 2) {
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_SICK, "$year-03-09", "$year-03-13", $now);
                $fullDay[$worker->id][] = ['from' => "$year-03-09", 'to' => "$year-03-13"];
            } elseif ($i % 4 === 3) {
                // Permiso de un día completo (p. ej. mudanza): no ficha ese día.
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_PERMIT, "$year-06-15", "$year-06-15", $now);
                $fullDay[$worker->id][] = ['from' => "$year-06-15", 'to' => "$year-06-15"];
            }

            // «Worker» (superávit): libranza a cuenta de la bolsa. No ficha ese día y
            // su ajuste time_off enlazado lo genera seedAdjustments (Compensation::sync).
            if ($i === 0) {
                $rows[] = $this->absenceRow($worker->id, Absence::TYPE_LEAVE, Absence::SUBTYPE_COMPENSATION, "$year-06-23", "$year-06-23", $now);
                $fullDay[$worker->id][] = ['from' => "$year-06-23", 'to' => "$year-06-23"];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Absence::query()->insert($chunk);
        }

        return $fullDay;
    }

    /**
     * Histórico de TODO el año en curso (1-ene → ayer): cada día que le toca trabajar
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
        $start = Carbon::create(now()->year, 1, 1);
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
                    'latitude' => self::LAT + mt_rand(-40, 40) / 1000,
                    'longitude' => self::LNG + mt_rand(-40, 40) / 1000,
                ]);
            } elseif ($i < 9) {
                // Turno abierto normal iniciado esta mañana.
                TimeEntry::query()->create([
                    'user_id' => $worker->id,
                    'clock_in' => now()->copy()->subMinutes(mt_rand(45, 240)),
                    'latitude' => self::LAT + mt_rand(-40, 40) / 1000,
                    'longitude' => self::LNG + mt_rand(-40, 40) / 1000,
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
        // Solo se geolocaliza el mes en curso: es el rango por defecto del mapa, y
        // sembrar el año entero lo llenaría de puntos sin aportar nada a la demo.
        $located = $in->gte(now()->startOfMonth());

        return [
            'user_id' => $userId,
            'clock_in' => $in,
            'clock_out' => $out,
            'end_reason' => $endReason,
            'latitude' => $located ? self::LAT + mt_rand(-40, 40) / 1000 : null,
            'longitude' => $located ? self::LNG + mt_rand(-40, 40) / 1000 : null,
            'clock_out_latitude' => $located ? self::LAT + mt_rand(-40, 40) / 1000 : null,
            'clock_out_longitude' => $located ? self::LNG + mt_rand(-40, 40) / 1000 : null,
            'created_at' => $out,
            'updated_at' => $out,
        ];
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

    /** NIF válido: 8 dígitos + letra de control. */
    private function nif(int $number): string
    {
        return sprintf('%08d%s', $number % 100_000_000, 'TRWAGMYFPDXBNJZSQVHLCKE'[$number % 23]);
    }
}
