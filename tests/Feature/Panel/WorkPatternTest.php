<?php

namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\HoursBalance;
use App\Support\WorkerReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Patrón de trabajo por trabajador. Antes se daba por hecho L–V para todos, así que
 * quien trabajaba fines de semana o jornada comprimida perdía saldo al ausentarse.
 */
class WorkPatternTest extends TestCase
{
    use RefreshDatabase;

    /** Semana natural completa del 6 al 12 de julio de 2026 (lunes a domingo). */
    private function week(): Carbon
    {
        return Carbon::parse('2026-07-12');
    }

    private function worksFullDays(User $worker, array $days, int $hours = 8): void
    {
        foreach ($days as $day) {
            TimeEntry::factory()->for($worker)->create([
                'clock_in' => $day.' 08:00:00',
                'clock_out' => Carbon::parse($day.' 08:00:00')->addHours($hours)->toDateTimeString(),
            ]);
        }
    }

    public function test_default_pattern_is_monday_to_friday(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        $this->assertSame(User::DEFAULT_WORKING_DAYS, $worker->effectiveWorkingDays());
        $this->assertSame(5, $worker->effectiveDaysPerWeek());
        $this->assertFalse($worker->hasRotatingPattern());
        $this->assertSame(8.0, round((new WorkerReport($worker, $this->week(), $this->week()))->dailyTarget(), 2));
    }

    public function test_compressed_week_makes_each_working_day_longer(): void
    {
        // 40 h en 4 días → jornadas de 10 h, no de 8.
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday'],
            'balance_since' => '2026-07-06',
        ]);

        $this->assertSame(4, $worker->effectiveDaysPerWeek());

        // Trabaja lunes, martes y miércoles (3 × 10 h) y libra el jueves por vacaciones.
        $this->worksFullDays($worker, ['2026-07-06', '2026-07-07', '2026-07-08'], 10);
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-09', 'end_date' => '2026-07-09', 'created_by' => $worker->id,
        ]);

        $balance = new HoursBalance($worker, $this->week());

        $this->assertSame(10.0, round($balance->report->absentHours, 2), 'el día libre vale una jornada de 10 h');
        $this->assertSame(0.0, $balance->total(), 'la semana queda cubierta: 3 turnos + 1 día excusado');
    }

    public function test_worker_on_a_weekend_pattern_accrues_target_on_those_days(): void
    {
        // Martes a sábado: el sábado devenga objetivo y el lunes no.
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => ['tuesday', 'wednesday', 'thursday', 'friday', 'saturday'],
            'balance_since' => '2026-07-06',
        ]);

        $this->worksFullDays($worker, ['2026-07-07', '2026-07-08', '2026-07-09', '2026-07-10', '2026-07-11']);

        $this->assertSame(0.0, (new HoursBalance($worker, $this->week()))->total());
    }

    public function test_vacation_on_a_working_saturday_is_excused(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => ['tuesday', 'wednesday', 'thursday', 'friday', 'saturday'],
            'balance_since' => '2026-07-06',
        ]);

        // Trabaja mar-vie (4 × 8 h) y libra el sábado por vacaciones.
        $this->worksFullDays($worker, ['2026-07-07', '2026-07-08', '2026-07-09', '2026-07-10']);
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-11', 'end_date' => '2026-07-11', 'created_by' => $worker->id,
        ]);

        $balance = new HoursBalance($worker, $this->week());

        $this->assertSame(8.0, round($balance->report->absentHours, 2));
        $this->assertSame(0.0, $balance->total(), 'antes el sábado no excusaba nada y restaba 8 h');
    }

    public function test_rotating_pattern_spreads_the_target_over_the_whole_week(): void
    {
        // 40 h en 5 días, pero los días cambian cada semana.
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => null, 'working_days_per_week' => 5,
            'balance_since' => '2026-07-06',
        ]);

        $this->assertTrue($worker->hasRotatingPattern());
        $this->assertSame(5, $worker->effectiveDaysPerWeek());

        // Esta semana le tocan miércoles a domingo.
        $this->worksFullDays($worker, ['2026-07-08', '2026-07-09', '2026-07-10', '2026-07-11', '2026-07-12']);

        $balance = new HoursBalance($worker, $this->week());

        $this->assertSame(40.0, round($balance->report->expectedHours, 2));
        $this->assertSame(0.0, $balance->total());
    }

    public function test_rotating_absence_is_worth_one_shift_on_any_day(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => null, 'working_days_per_week' => 5,
            'balance_since' => '2026-07-06',
        ]);

        // Le tocaban 5 turnos; libra el sábado y trabaja los otros 4.
        $this->worksFullDays($worker, ['2026-07-08', '2026-07-09', '2026-07-10', '2026-07-12']);
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-11', 'end_date' => '2026-07-11', 'created_by' => $worker->id,
        ]);

        $balance = new HoursBalance($worker, $this->week());

        $this->assertSame(8.0, round($balance->report->absentHours, 2), 'un día de ausencia vale un turno (40/5)');
        $this->assertSame(0.0, $balance->total());
    }

    public function test_rotating_full_week_of_holiday_never_excuses_more_than_the_week(): void
    {
        // Sin tope, 7 días × 8 h excusarían 56 h cuando la semana solo exige 40.
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => null, 'working_days_per_week' => 5,
            'balance_since' => '2026-07-06',
        ]);

        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-12', 'created_by' => $worker->id,
        ]);

        $balance = new HoursBalance($worker, $this->week());

        $this->assertSame(40.0, round($balance->report->absentHours, 2));
        $this->assertSame(0.0, round($balance->report->expectedHours, 2));
        $this->assertSame(0.0, $balance->total());
    }

    public function test_compensation_charges_exactly_what_the_pattern_excuses(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday'], // jornadas de 10 h
            'balance_opening' => 10,
            'balance_since' => '2026-07-06',
        ]);

        $this->actingAs($admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06',
        ])->assertRedirect(route('panel.absences.index'));

        // Trabaja los otros 3 días de su patrón: la semana queda cubierta y el saldo a 0.
        $this->worksFullDays($worker, ['2026-07-07', '2026-07-08', '2026-07-09'], 10);

        $balance = new HoursBalance($worker->refresh(), $this->week());

        // El cargo debe ser la jornada real (10 h), no 40/5.
        $this->assertSame(10.0, $balance->compensationHours());
        $this->assertSame(0.0, $balance->total());
    }

    /**
     * Los cuatro períodos de contrato (día, semana, mes y sin definir) tienen que
     * respetar el patrón: una semana natural completa debe exigir siempre el
     * equivalente semanal del contrato, se trabaje en 4, 5 o 7 días.
     *
     * @return list<array{0: string, 1: float, 2: array<string>|null, 3: int|null, 4: float}>
     */
    public static function contractPeriods(): array
    {
        return [
            // período, horas, días fijos, días/semana rotativos, objetivo de la semana
            'día · patrón L–V' => ['day', 8, User::DEFAULT_WORKING_DAYS, null, 40.0],
            'día · 4 días' => ['day', 10, ['monday', 'tuesday', 'wednesday', 'thursday'], null, 40.0],
            'día · rotativo 5' => ['day', 8, null, 5, 40.0],
            'semana · patrón L–V' => ['week', 40, User::DEFAULT_WORKING_DAYS, null, 40.0],
            'semana · 4 días' => ['week', 40, ['monday', 'tuesday', 'wednesday', 'thursday'], null, 40.0],
            'semana · rotativo 6' => ['week', 40, null, 6, 40.0],
            // Mensual: 160 h/mes ÷ 4,333 semanas = 36,92 h por semana natural.
            'mes · patrón L–V' => ['month', 160, User::DEFAULT_WORKING_DAYS, null, 36.92],
            'mes · rotativo 5' => ['month', 160, null, 5, 36.92],
        ];
    }

    /**
     * @param  array<string>|null  $days
     */
    #[DataProvider('contractPeriods')]
    public function test_a_full_week_always_demands_the_weekly_contract(string $period, float $hours, ?array $days, ?int $perWeek, float $expected): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => $hours, 'contract_period' => $period,
            'working_days' => $days, 'working_days_per_week' => $perWeek,
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertSame($expected, round($report->expectedHours, 2));
    }

    /**
     * Y una ausencia de día completo vale siempre UNA jornada, sea cual sea el período.
     *
     * @param  array<string>|null  $days
     */
    #[DataProvider('contractPeriods')]
    public function test_a_day_of_absence_is_worth_one_shift_in_every_contract_period(string $period, float $hours, ?array $days, ?int $perWeek, float $weekly): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => $hours, 'contract_period' => $period,
            'working_days' => $days, 'working_days_per_week' => $perWeek,
        ]);

        // El lunes 6 está en todos los patrones de la tabla (fijos y rotativos).
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-06', 'created_by' => $worker->id,
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());
        $shift = $weekly / $worker->effectiveDaysPerWeek();

        $this->assertSame(round($shift, 2), round($report->absentHours, 2));
        $this->assertSame(round($weekly - $shift, 2), round($report->expectedHours, 2));
    }

    public function test_a_part_timer_over_their_contract_is_flagged_below_the_legal_cap(): void
    {
        // 20 h/semana que hace 39 h: no llega al tope legal de 40, pero casi dobla
        // lo pactado. Antes no saltaba ningún aviso.
        $worker = User::factory()->worker()->create(['contract_hours' => 20, 'contract_period' => 'week']);
        $this->worksFullDays($worker, ['2026-07-06', '2026-07-07', '2026-07-08'], 13);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertSame(20.0, $report->contractWeeklyHours);
        $this->assertSame(39.0, $report->maxWeeklyHours);
        $this->assertFalse($report->hasWeekOverCap, 'no llega a las 40 h legales');
        $this->assertTrue($report->hasWeekOverContract);
    }

    public function test_the_legal_cap_notice_replaces_the_contract_one(): void
    {
        // Por encima de 40 h manda el aviso legal: no se dan los dos a la vez.
        $worker = User::factory()->worker()->create(['contract_hours' => 20, 'contract_period' => 'week']);
        $this->worksFullDays($worker, ['2026-07-06', '2026-07-07', '2026-07-08', '2026-07-09'], 11);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertSame(44.0, $report->maxWeeklyHours);
        $this->assertTrue($report->hasWeekOverCap);
        $this->assertFalse($report->hasWeekOverContract);
    }

    /**
     * El aviso de incoherencia comparaba las horas como texto: en un turno nocturno
     * la entrada ("22:00") salía mayor que la salida ("06:00") y el solape se
     * calculaba al revés, así que no avisaba de conflictos reales.
     */
    public function test_absence_conflict_is_detected_on_a_night_shift(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        // Turno nocturno del jueves 22:00 al viernes 06:00.
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-09 22:00:00',
            'clock_out' => '2026-07-10 06:00:00',
        ]);

        // Permiso parcial de 23:00 a 23:30 del jueves: pisa el turno.
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE, 'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-09', 'end_date' => '2026-07-09',
            'start_time' => '23:00', 'end_time' => '23:30', 'created_by' => $worker->id,
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertTrue($report->hasAbsenceConflict);
    }

    public function test_an_absence_outside_the_night_shift_is_not_flagged(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-09 22:00:00',
            'clock_out' => '2026-07-10 06:00:00',
        ]);

        // Permiso de mañana del jueves: no toca el turno de noche.
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE, 'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-09', 'end_date' => '2026-07-09',
            'start_time' => '09:00', 'end_time' => '13:00', 'created_by' => $worker->id,
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertFalse($report->hasAbsenceConflict);
    }

    public function test_worker_without_contract_period_has_no_target_whatever_the_pattern(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => null, 'contract_period' => null,
            'working_days' => ['monday', 'saturday'],
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-07-06'), $this->week());

        $this->assertNull($report->dailyTarget());
        $this->assertNull($report->expectedHours);
        $this->assertNull($report->differenceHours());
        $this->assertSame(0.0, $report->absentHours);
        $this->assertFalse((new HoursBalance($worker, $this->week()))->hasContract());
    }

    public function test_admin_can_save_a_fixed_pattern_and_switch_it_to_rotating(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        $payload = fn (array $extra) => [
            'name' => $worker->name, 'role' => User::ROLE_USER, 'nif' => $worker->nif, 'active' => 1,
            'contract_hours' => 40, 'contract_period' => 'week',
        ] + $extra;

        $this->actingAs($admin)->put(route('panel.users.update', $worker), $payload([
            'work_pattern' => 'fixed',
            'working_days' => ['tuesday', 'saturday'],
            'working_days_per_week' => 3, // debe descartarse: manda el conjunto de días
        ]))->assertRedirect(route('panel.users.index'));

        $worker->refresh();
        $this->assertSame(['tuesday', 'saturday'], $worker->effectiveWorkingDays());
        $this->assertNull($worker->working_days_per_week);

        $this->actingAs($admin)->put(route('panel.users.update', $worker), $payload([
            'work_pattern' => 'rotating',
            'working_days' => ['monday'], // debe descartarse
            'working_days_per_week' => 6,
        ]))->assertRedirect(route('panel.users.index'));

        $worker->refresh();
        $this->assertNull($worker->working_days);
        $this->assertTrue($worker->hasRotatingPattern());
        $this->assertSame(6, $worker->effectiveDaysPerWeek());
    }

    public function test_rotating_pattern_requires_the_number_of_days(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create();

        $this->actingAs($admin)->put(route('panel.users.update', $worker), [
            'name' => $worker->name, 'role' => User::ROLE_USER, 'nif' => $worker->nif, 'active' => 1,
            'work_pattern' => 'rotating',
        ])->assertSessionHasErrors('working_days_per_week');
    }
}
