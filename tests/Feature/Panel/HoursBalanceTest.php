<?php
namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\HoursAdjustment;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\HoursBalance;
use App\Support\WorkerReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HoursBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_is_opening_plus_worked_minus_target(): void
    {
        // Contrato 8 h/día, corte el lunes 6-jul, saldo inicial +5 h.
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 8,
            'contract_period' => 'day',
            'balance_opening' => 5,
            'balance_since'   => '2026-07-06',
        ]);

        // Trabaja 10 h ese lunes → +2 h frente al objetivo diario de 8 h.
        TimeEntry::factory()->for($worker)->create([
            'clock_in'  => '2026-07-06 08:00:00',
            'clock_out' => '2026-07-06 18:00:00',
        ]);

        $balance = new HoursBalance($worker, Carbon::parse('2026-07-06'));

        $this->assertSame(2.0, $balance->periodDifference());
        $this->assertSame(7.0, $balance->total()); // 5 inicial + 2 del período
    }

    public function test_justified_absence_is_neutral_but_unjustified_counts_against(): void
    {
        $make = fn(string $subtype) => tap(User::factory()->worker()->create([
            'contract_hours'  => 8,
            'contract_period' => 'day',
            'balance_since'   => '2026-07-06',
        ]), function (User $worker) use ($subtype) {
            // Sin fichar, ausencia de día completo lunes+martes (2 días laborables).
            Absence::create([
                'user_id'    => $worker->id,
                'type'       => $subtype === Absence::SUBTYPE_UNJUSTIFIED ? Absence::TYPE_LEAVE : Absence::TYPE_VACATION,
                'subtype'    => $subtype,
                'start_date' => '2026-07-06',
                'end_date'   => '2026-07-07',
                'created_by' => $worker->id,
            ]);
        });

        $on = Carbon::parse('2026-07-07');

        // Justificada (vacaciones): reduce el objetivo → saldo neutro (0).
        $justified = new HoursBalance($make(Absence::SUBTYPE_PERSONAL), $on);
        $this->assertSame(0.0, $justified->total());

        // Injustificada: NO reduce el objetivo → déficit de 16 h (2 días × 8 h).
        $unjustified = new HoursBalance($make(Absence::SUBTYPE_UNJUSTIFIED), $on);
        $this->assertSame(-16.0, $unjustified->total());
    }

    public function test_adjustments_settle_hours_from_the_balance(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 8,
            'contract_period' => 'day',
            'balance_since'   => '2026-07-06',
        ]);

        // Trabaja justo el objetivo del lunes → diferencia 0, saldo 0.
        TimeEntry::factory()->for($worker)->create([
            'clock_in'  => '2026-07-06 08:00:00',
            'clock_out' => '2026-07-06 16:00:00',
        ]);

        $on = Carbon::parse('2026-07-06');
        $this->assertSame(0.0, (new HoursBalance($worker, $on))->total());

        // Compensar 3 h (pagadas) resta del saldo; una corrección +1 h suma.
        HoursAdjustment::create(['user_id' => $worker->id, 'date' => '2026-07-06', 'hours' => -3, 'kind' => HoursAdjustment::KIND_PAID]);
        HoursAdjustment::create(['user_id' => $worker->id, 'date' => '2026-07-06', 'hours' => 1, 'kind' => HoursAdjustment::KIND_MANUAL]);

        $this->assertSame(-2.0, (new HoursBalance($worker, $on))->total());
    }

    public function test_admin_can_add_and_delete_a_balance_adjustment(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        $this->actingAs($admin)->post(route('panel.users.adjustments.store', $worker), [
            'date' => '2026-07-06', 'hours' => -2, 'kind' => 'paid', 'reason' => 'Pagada en nómina',
        ])->assertRedirect(route('panel.users.balance', $worker));

        $this->assertDatabaseHas('hours_adjustments', ['user_id' => $worker->id, 'kind' => 'paid']);

        $adjustment = HoursAdjustment::first();
        $this->actingAs($admin)
            ->delete(route('panel.users.adjustments.destroy', [$worker, $adjustment]))
            ->assertRedirect(route('panel.users.balance', $worker));

        $this->assertDatabaseMissing('hours_adjustments', ['id' => $adjustment->id]);
    }

    public function test_compensation_absence_spends_the_balance_exactly_once(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 8,
            'contract_period' => 'day',
            'balance_opening' => 8, // +8 h de superávit por compensar
            'balance_since'   => '2026-07-06',
        ]);

        // Libranza de un día completo (lunes 6-jul) a cuenta de la bolsa.
        $this->actingAs($admin)->post('/panel/absences', [
            'user_id'    => $worker->id,
            'type'       => Absence::TYPE_LEAVE,
            'subtype'    => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06',
        ])->assertRedirect(route('panel.absences.index'));

        // El gasto no se guarda en ninguna parte: se deriva de la propia ausencia.
        $this->assertDatabaseCount('hours_adjustments', 0);

        $balance = new HoursBalance($worker->refresh(), Carbon::parse('2026-07-06'));
        $this->assertSame(0.0, $balance->periodDifference(), 'el día de libranza debe quedar neutro');
        $this->assertSame(8.0, $balance->compensationHours());
        $this->assertSame(0.0, $balance->total(), 'el superávit se gasta UNA vez, no dos');
    }

    public function test_deleting_a_compensation_absence_leaves_no_charge_behind(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 8, 'contract_period' => 'day',
            'balance_opening' => 8, 'balance_since'   => '2026-07-06',
        ]);

        $this->actingAs($admin)->post('/panel/absences', [
            'user_id'    => $worker->id,
            'type'       => Absence::TYPE_LEAVE,
            'subtype'    => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06',
        ]);

        $on     = Carbon::parse('2026-07-06');
        $before = new HoursBalance($worker->refresh(), $on);
        $this->assertSame(0.0, $before->periodDifference(), 'la libranza excusa el objetivo');
        $this->assertSame(8.0, $before->compensationHours(), 'y gasta el saldo');

        $absence = Absence::where('user_id', $worker->id)->firstOrFail();
        $this->actingAs($admin)->delete("/panel/absences/{$absence->id}");

        // Sin ausencia no queda ningún cargo colgado: el día pasa a ser un día sin
        // cubrir (déficit de 8 h) en vez de una libranza, y no hay nada que deshacer.
        $after = new HoursBalance($worker->refresh(), $on);
        $this->assertSame(0.0, $after->compensationHours());
        $this->assertSame(-8.0, $after->periodDifference());
        $this->assertDatabaseCount('hours_adjustments', 0);
    }

    public function test_time_off_cannot_be_registered_as_a_manual_adjustment(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        // Anotar una libranza a mano restaría dos veces: solo existe como ausencia.
        $this->actingAs($admin)->post(route('panel.users.adjustments.store', $worker), [
            'date' => now()->toDateString(), 'hours' => -8, 'kind' => 'time_off',
        ])->assertSessionHasErrors('kind');

        $this->assertDatabaseCount('hours_adjustments', 0);
    }

    /**
     * Los tres descuadres que motivaron derivar el gasto en vez de guardarlo: mover
     * la fecha de corte, cambiar el contrato y una libranza que pisa un festivo.
     */
    public function test_compensation_charge_follows_the_balance_window(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 40, 'contract_period' => 'week',
            'balance_opening' => 0, 'balance_since'    => '2026-07-06',
        ]);

        // Libranza de lunes a viernes: 5 jornadas de 8 h.
        $this->actingAs($admin)->post('/panel/absences', [
            'user_id'    => $worker->id,
            'type'       => Absence::TYPE_LEAVE,
            'subtype'    => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-10',
        ]);

        $on = Carbon::parse('2026-07-10');
        $this->assertSame(-40.0, (new HoursBalance($worker->refresh(), $on))->total());

        // Mover el corte al miércoles deja fuera 2 días: el cargo baja con la ventana.
        $worker->update(['balance_since' => '2026-07-08']);
        $this->assertSame(-24.0, (new HoursBalance($worker->refresh(), $on))->total());
    }

    public function test_compensation_charge_follows_the_current_contract(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 40, 'contract_period' => 'week',
            'balance_opening' => 8, 'balance_since'    => '2026-07-06',
        ]);

        $this->actingAs($admin)->post('/panel/absences', [
            'user_id'    => $worker->id,
            'type'       => Absence::TYPE_LEAVE,
            'subtype'    => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06',
        ]);

        $on = Carbon::parse('2026-07-06');
        $this->assertSame(0.0, (new HoursBalance($worker->refresh(), $on))->total());

        // Media jornada: ese mismo día pasa a valer 4 h, y el cargo con él.
        $worker->update(['contract_hours' => 20]);
        $this->assertSame(4.0, (new HoursBalance($worker->refresh(), $on))->total());
    }

    public function test_compensation_does_not_charge_a_day_that_was_already_free(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 40, 'contract_period' => 'week',
            'balance_opening' => 40, 'balance_since'   => '2026-07-06',
        ]);

        // Festivo de empresa antiguo (sin trabajador) el miércoles.
        Absence::create([
            'user_id'    => null, 'type'             => Absence::TYPE_HOLIDAY, 'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-07-08', 'end_date' => '2026-07-08', 'created_by'       => $admin->id,
        ]);

        $this->actingAs($admin)->post('/panel/absences', [
            'user_id'    => $worker->id,
            'type'       => Absence::TYPE_LEAVE,
            'subtype'    => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-10',
        ]);

        $balance = new HoursBalance($worker->refresh(), Carbon::parse('2026-07-10'));

        $this->assertSame(32.0, $balance->compensationHours(), 'el miércoles ya era festivo: no se cobra');
        $this->assertSame(8.0, $balance->total());
    }

    public function test_adjustment_outside_the_balance_window_is_rejected(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours' => 40, 'contract_period' => 'week',
            'balance_since'  => now()->startOfYear()->toDateString(),
        ]);

        // Fuera de [fecha de corte, hoy] el ajuste se guardaría pero no computaría.
        $this->actingAs($admin)->post(route('panel.users.adjustments.store', $worker), [
            'date' => now()->addMonth()->toDateString(), 'hours' => -2, 'kind' => 'paid',
        ])->assertSessionHasErrors('date');

        $this->actingAs($admin)->post(route('panel.users.adjustments.store', $worker), [
            'date' => now()->subYear()->toDateString(), 'hours' => -2, 'kind' => 'paid',
        ])->assertSessionHasErrors('date');

        $this->assertDatabaseCount('hours_adjustments', 0);
    }

    public function test_daily_target_does_not_depend_on_the_range_measured(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 40, 'contract_period' => 'week']);

        // La jornada diaria es del CONTRATO: 40 h/semana → 8 h por día laborable,
        // se mire desde un lunes suelto o desde el año entero. (Antes, prorrateando
        // por días naturales, un lunes suelto daba 40/7 = 5,71 h y el año 8,03 h, así
        // que la misma ausencia excusaba cantidades distintas → compensaciones descuadradas.)
        $oneDay = new WorkerReport($worker, Carbon::parse('2026-07-06'), Carbon::parse('2026-07-06'));
        $year   = new WorkerReport($worker, Carbon::parse('2026-01-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(8.0, round($oneDay->dailyTarget(), 2));
        $this->assertSame(8.0, round($year->dailyTarget(), 2));

        // Y una semana laboral completa (L–V) exige 40 h, no 28,57.
        $week = new WorkerReport($worker, Carbon::parse('2026-07-06'), Carbon::parse('2026-07-10'));
        $this->assertSame(40.0, round($week->expectedHours, 2));
    }

    public function test_worker_without_contract_has_no_balance(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours'  => null,
            'contract_period' => null,
        ]);

        $this->assertFalse((new HoursBalance($worker))->hasContract());
        $this->assertNull((new HoursBalance($worker))->total());
    }

    public function test_annual_overtime_excludes_hours_compensated_with_rest_but_not_paid_ones(): void
    {
        $on = Carbon::parse('2026-07-06');

        // El objetivo va desde el 1 de enero, así que hay que cubrirlo entero: con un
        // solo fichaje el déficit se come el superávit y todo saldría 0.
        $build = function (bool $compensated, bool $paid) use ($on) {
            $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);
            $rows   = [];

            for ($day = Carbon::parse('2026-01-01'); $day->lte($on); $day->addDay()) {
                if ($day->isWeekend()) {
                    continue;
                }

                $date    = $day->toDateString();
                $partial = $compensated && $date === '2026-03-09';

                // El día de la libranza trabaja 6 h: las otras 2 las excusa la ausencia.
                $start = $day->copy()->setTime($partial ? 10 : 8, 0);
                $hours = $date === '2026-01-05' ? 10 : ($partial ? 6 : 8);

                $rows[] = [
                    'user_id'    => $worker->id,
                    'clock_in'   => $start,
                    'clock_out'  => $start->copy()->addHours($hours),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            TimeEntry::insert($rows);

            if ($compensated) {
                Absence::create([
                    'user_id'    => $worker->id, 'type'      => Absence::TYPE_LEAVE,
                    'subtype'    => Absence::SUBTYPE_COMPENSATION,
                    'start_date' => '2026-03-09', 'end_date' => '2026-03-09',
                    'start_time' => '08:00', 'end_time'      => '10:00',
                    'created_by' => $worker->id,
                ]);
            }

            if ($paid) {
                HoursAdjustment::create([
                    'user_id' => $worker->id, 'date' => '2026-01-05',
                    'hours'   => -2, 'kind'          => HoursAdjustment::KIND_PAID,
                ]);
            }

            return $worker;
        };

        $this->assertSame(2.0, WorkerReport::annualOvertime($build(false, false), $on));
        $this->assertSame(2.0, WorkerReport::annualOvertime($build(false, true), $on), 'las pagadas siguen computando (art. 35.2 ET)');
        $this->assertSame(0.0, WorkerReport::annualOvertime($build(true, false), $on), 'las compensadas con descanso no computan');
    }

    /**
     * Art. 35.2 ET: solo salen del tope de 80 h las horas compensadas con descanso
     * DENTRO de los 4 meses siguientes. Pasado el plazo, computan igual.
     */
    public function test_rest_compensation_only_leaves_the_annual_cap_within_four_months(): void
    {
        $on = Carbon::parse('2026-12-31');

        // Trabajador que cumple su jornada TODO el año salvo un lunes de enero en el
        // que hace 8 h de más. Opcionalmente libra un día a cuenta de esas horas.
        $build = function (?string $compensationDate) use ($on) {
            $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

            if ($compensationDate !== null) {
                Absence::create([
                    'user_id'    => $worker->id, 'type'           => Absence::TYPE_LEAVE,
                    'subtype'    => Absence::SUBTYPE_COMPENSATION,
                    'start_date' => $compensationDate, 'end_date' => $compensationDate,
                    'created_by' => $worker->id,
                ]);
            }

            $rows = [];

            for ($day = Carbon::parse('2026-01-01'); $day->lte($on); $day->addDay()) {
                if ($day->isWeekend() || $day->toDateString() === $compensationDate) {
                    continue;
                }

                $start = $day->copy()->setTime(8, 0);
                $hours = $day->toDateString() === '2026-01-05' ? 16 : 8; // el exceso

                $rows[] = [
                    'user_id'    => $worker->id,
                    'clock_in'   => $start,
                    'clock_out'  => $start->copy()->addHours($hours),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            TimeEntry::insert($rows);

            return $worker;
        };

        // Sin compensar: las 8 h de más computan para el tope.
        $this->assertSame(8.0, WorkerReport::annualOvertime($build(null), $on));

        // Libranza en marzo (2 meses después): en plazo, salen del tope.
        $this->assertSame(0.0, WorkerReport::annualOvertime($build('2026-03-09'), $on));

        // Libranza en noviembre (10 meses después): fuera de plazo, siguen computando.
        $this->assertSame(8.0, WorkerReport::annualOvertime($build('2026-11-09'), $on));
    }

    /** Un desglose que no cuadre con la cifra que desglosa es peor que no darlo. */
    public function test_the_absence_deduction_breaks_down_into_the_absences_behind_it(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => 8, 'contract_period' => 'day', 'balance_since' => '2026-07-06',
        ]);

        // Lunes de vacaciones (día completo) y martes con un permiso de 3 h.
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-06',
        ]);
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-07', 'end_date' => '2026-07-07',
            'start_time' => '09:00', 'end_time' => '12:00',
        ]);

        $balance = new HoursBalance($worker, Carbon::parse('2026-07-07'));

        $this->assertCount(2, $balance->absences());
        $this->assertSame([8.0, 3.0], $balance->absences()->map(
            fn (Absence $absence) => $balance->absenceHours($absence),
        )->all());
        $this->assertSame(11.0, $balance->report->absentHours, 'el desglose suma el total');
    }

    /** La línea de libranzas solo responde de las compensaciones, no del resto. */
    public function test_only_compensation_absences_are_listed_as_time_off(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours' => 8, 'contract_period' => 'day', 'balance_since' => '2026-07-06',
        ]);

        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-07-06', 'end_date' => '2026-07-06',
        ]);
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-07', 'end_date' => '2026-07-07',
        ]);

        $balance = new HoursBalance($worker, Carbon::parse('2026-07-07'));

        $this->assertCount(1, $balance->compensations());
        $this->assertSame(Absence::SUBTYPE_COMPENSATION, $balance->compensations()->first()->subtype);
        $this->assertSame(8.0, $balance->compensationHours());
    }

    /** Si no fuera el mismo registro, el saldo dependería de por dónde se compensó. */
    public function test_admin_can_book_time_off_from_the_balance_page(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours' => 8, 'contract_period' => 'day',
            'balance_opening' => 8, 'balance_since' => '2026-07-06',
        ]);

        $this->actingAs($admin)->post(route('panel.users.compensations.store', $worker), [
            'start_date' => '2026-07-06',
            'note' => 'A cuenta del superávit',
        ])->assertRedirect(route('panel.users.balance', $worker));

        $this->assertDatabaseHas('absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_COMPENSATION,
            'start_date' => '2026-07-06',
            'end_date' => '2026-07-06', // "hasta" vacío es el mismo día
            'created_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('hours_adjustments', 0);

        $balance = new HoursBalance($worker->refresh(), Carbon::parse('2026-07-06'));
        $this->assertSame(8.0, $balance->compensationHours());
        $this->assertSame(0.0, $balance->total());
    }

    public function test_time_off_booked_from_the_balance_can_be_partial(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours' => 8, 'contract_period' => 'day',
            'balance_opening' => 8, 'balance_since' => '2026-07-06',
        ]);

        $this->actingAs($admin)->post(route('panel.users.compensations.store', $worker), [
            'start_date' => '2026-07-06', 'start_time' => '09:00', 'end_time' => '11:00',
        ])->assertRedirect(route('panel.users.balance', $worker));

        $balance = new HoursBalance($worker->refresh(), Carbon::parse('2026-07-06'));
        $this->assertSame(2.0, $balance->compensationHours());
    }

    /** Hereda las reglas del formulario de ausencias: no se libra sobre horas fichadas. */
    public function test_time_off_from_the_balance_cannot_cover_worked_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create([
            'contract_hours' => 8, 'contract_period' => 'day', 'balance_since' => '2026-07-06',
        ]);

        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-06 08:00:00',
            'clock_out' => '2026-07-06 16:00:00',
        ]);

        $this->actingAs($admin)
            ->post(route('panel.users.compensations.store', $worker), ['start_date' => '2026-07-06'])
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_admin_cannot_book_time_off_for_a_superadmin(): void
    {
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->post(route('panel.users.compensations.store', $superadmin), ['start_date' => '2026-07-06'])
            ->assertSessionHasErrors('user_id'); // no es un trabajador: la ruta no lo admite

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_admin_can_view_a_worker_balance_page(): void
    {
        $admin  = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['name' => 'Bolsa Worker']);

        $this->actingAs($admin)
            ->get(route('panel.users.balance', $worker))
            ->assertOk()
            ->assertSee('Bolsa Worker')
            ->assertSee(__('app.balance.title'));
    }

    public function test_admin_cannot_view_a_superadmin_balance(): void
    {
        $admin      = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($admin)
            ->get(route('panel.users.balance', $superadmin))
            ->assertForbidden();
    }
}
