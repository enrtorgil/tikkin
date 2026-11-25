<?php

namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\WorkerReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    /** Ficha de empresa mínima que espera la plantilla del PDF. */
    private const COMPANY = ['name' => 'Empresa Test S.L.', 'cif' => 'B12345678', 'address' => 'Calle Falsa 1'];

    private User $admin;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->worker = User::factory()->worker()->create([
            'name' => 'María García',
            'contract_hours' => 40,
            'contract_period' => 'week',
        ]);
    }

    private function createWeekOfEntries(): void
    {
        // Lunes a viernes de la semana del 2026-06-01, 8h al día = 40h
        foreach (range(1, 5) as $day) {
            TimeEntry::factory()->for($this->worker)->create([
                'clock_in' => "2026-06-0{$day} 09:00:00",
                'clock_out' => "2026-06-0{$day} 17:00:00",
            ]);
        }
    }

    /**
     * El PDF se firma, así que la cifra rotulada «horas de contrato» tiene que ser
     * la del contrato: si una ausencia rebaja el objetivo, se desglosa en vez de
     * cambiar el número en silencio.
     */
    public function test_the_signed_pdf_breaks_down_the_hours_excused_by_absences(): void
    {
        $this->createWeekOfEntries();

        // Un día de vacaciones excusa una jornada (40 h / 5 días = 8 h)
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-06-04',
            'end_date' => '2026-06-04',
        ]);

        $html = view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
        ])->render();

        // Contrato íntegro, lo descontado, y el resultado exigible
        $this->assertStringContainsString('40,00', $html);
        $this->assertStringContainsString(__('app.reports.absences_deducted'), $html);
        $this->assertStringContainsString('8,00', $html);
        $this->assertStringContainsString(__('app.reports.required_hours'), $html);
        $this->assertStringContainsString('32,00', $html);
    }

    public function test_the_pdf_stays_short_when_there_are_no_absences(): void
    {
        $this->createWeekOfEntries();

        $html = view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
        ])->render();

        $this->assertStringNotContainsString(__('app.reports.absences_deducted'), $html);
        $this->assertStringNotContainsString(__('app.reports.required_hours'), $html);
    }

    public function test_pdf_numbers_follow_the_session_language(): void
    {
        $this->createWeekOfEntries();

        $render = fn () => view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
        ])->render();

        app()->setLocale('es');
        $this->assertStringContainsString('40,00', $render());

        app()->setLocale('en');
        $this->assertStringContainsString('40.00', $render());
    }

    public function test_report_calculates_worked_vs_contract_hours(): void
    {
        $this->createWeekOfEntries();

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(5, $report->entries->count());
        $this->assertSame(40.0, $report->workedHours());
        $this->assertSame('40:00', $report->workedFormatted());
        // 7 días de rango con contrato de 40h/semana = 40h esperadas
        $this->assertSame(40.0, $report->expectedHours);
        $this->assertSame(0.0, $report->differenceHours());
    }

    public function test_justified_absence_reduces_expected_hours(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // Vacaciones martes y miércoles de la semana del 2026-06-01
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-03',
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        // 5 laborables − 2 de vacaciones (8h/día) = 24h esperadas
        $this->assertSame(16.0, $report->absentHours);
        $this->assertSame(24.0, $report->expectedHours);
    }

    public function test_partial_absence_reduces_expected_by_its_hours(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // Permiso parcial de 2h el martes 2026-06-02 (12:00–14:00)
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-02',
            'start_time' => '12:00',
            'end_time' => '14:00',
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        // 5 × 8h = 40h, menos 2h del permiso = 38h
        $this->assertSame(2.0, $report->absentHours);
        $this->assertSame(38.0, $report->expectedHours);
    }

    public function test_two_partial_absences_same_day_are_summed(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // Martes 2026-06-02: permiso 09:00–10:00 (1h) + 16:00–17:00 (1h) = 2h
        Absence::create(['user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE, 'start_date' => '2026-06-02', 'end_date' => '2026-06-02', 'start_time' => '09:00', 'end_time' => '10:00']);
        Absence::create(['user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE, 'start_date' => '2026-06-02', 'end_date' => '2026-06-02', 'start_time' => '16:00', 'end_time' => '17:00']);

        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(2.0, $report->absentHours);
        $this->assertSame(38.0, $report->expectedHours);
    }

    public function test_working_during_a_full_day_absence_is_flagged(): void
    {
        // Vacaciones el martes pero hay un fichaje ese día → conflicto (a revisar)
        Absence::create(['user_id' => $this->worker->id, 'type' => Absence::TYPE_VACATION, 'start_date' => '2026-06-02', 'end_date' => '2026-06-02']);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-02 09:00:00', 'clock_out' => '2026-06-02 13:00:00',
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertTrue($report->hasAbsenceConflict);
    }

    public function test_no_absence_conflict_when_entry_is_on_another_day(): void
    {
        Absence::create(['user_id' => $this->worker->id, 'type' => Absence::TYPE_VACATION, 'start_date' => '2026-06-02', 'end_date' => '2026-06-02']);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-03 09:00:00', 'clock_out' => '2026-06-03 13:00:00', // otro día
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertFalse($report->hasAbsenceConflict);
    }

    public function test_company_wide_holiday_reduces_expected_for_everyone(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // Festivo de empresa (user_id null) el lunes 2026-06-01
        Absence::create([
            'user_id' => null,
            'type' => Absence::TYPE_HOLIDAY,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-01',
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(8.0, $report->absentHours);
        $this->assertSame(32.0, $report->expectedHours); // 4 × 8h
    }

    public function test_unjustified_absence_does_not_reduce_expected(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_UNJUSTIFIED,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-02',
        ]);

        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(0.0, $report->absentHours);
        $this->assertSame(40.0, $report->expectedHours); // sin reducir
    }

    public function test_annual_overtime_is_the_positive_yearly_balance(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // 2026-01-01 es jueves (laborable): trabaja 12h, esperadas 8h → +4h de extra
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-01-01 08:00:00',
            'clock_out' => '2026-01-01 20:00:00',
        ]);

        $this->assertSame(4.0, WorkerReport::annualOvertime($worker, Carbon::parse('2026-01-01')));
    }

    public function test_daily_contract_uses_weekdays_only(): void
    {
        $worker = User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);

        // 2026-06-01 es lunes → del 1 al 7 hay 5 días laborables
        $report = new WorkerReport($worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(40.0, $report->expectedHours);
    }

    public function test_overnight_shift_counts_under_its_start_day(): void
    {
        // Turno nocturno: domingo 22:00 → lunes 06:00 = 8 h, imputado al día de inicio
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-07 22:00:00', // 2026-06-07 es domingo
            'clock_out' => '2026-06-08 06:00:00',
            'end_reason' => TimeEntry::END_SHIFT,
        ]);

        // Rango que incluye el domingo de inicio (aunque el turno termine el lunes)
        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(8.0, $report->workedHours());
    }

    public function test_report_totals_break_time(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 09:00:00', 'clock_out' => '2026-06-01 14:00:00', 'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 15:00:00', 'clock_out' => '2026-06-01 18:00:00', 'end_reason' => TimeEntry::END_SHIFT,
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-01'));

        $this->assertSame(3600, $report->breakSeconds); // 1 h de pausa
        $this->assertSame('1:00', $report->breakFormatted());
    }

    public function test_break_across_midnight_counts_in_report(): void
    {
        // Turno nocturno partido: 22:00→23:30 (pausa) y 00:15→06:00 (día siguiente)
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 22:00:00', 'clock_out' => '2026-06-01 23:30:00', 'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-02 00:15:00', 'clock_out' => '2026-06-02 06:00:00', 'end_reason' => TimeEntry::END_SHIFT,
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-02'));

        // La pausa 23:30 → 00:15 (45 min) cuenta aunque cruce medianoche
        $this->assertSame(45 * 60, $report->breakSeconds);
    }

    public function test_weekly_cap_is_flagged(): void
    {
        // 6 días × 8 h = 48 h en la misma semana ISO → supera el tope de 40 h
        foreach (range(1, 6) as $day) {
            TimeEntry::factory()->for($this->worker)->create([
                'clock_in' => "2026-06-0{$day} 09:00:00", 'clock_out' => "2026-06-0{$day} 17:00:00",
            ]);
        }

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertTrue($report->hasWeekOverCap);
        $this->assertSame(48.0, $report->maxWeeklyHours);
    }

    public function test_open_entries_are_excluded_but_reported(): void
    {
        $this->createWeekOfEntries();
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-03 20:00:00',
            'clock_out' => null,
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07'));

        $this->assertSame(40.0, $report->workedHours());
        $this->assertSame(1, $report->openEntriesCount);
    }

    public function test_preview_shows_totals_and_difference(): void
    {
        $this->createWeekOfEntries();

        $this->actingAs($this->admin)
            ->get('/panel/reports?from=2026-06-01&to=2026-06-07')
            ->assertOk()
            ->assertSee('María García')
            ->assertSee('40:00')
            ->assertSee(__('app.reports.total_worked'));
    }

    public function test_preview_can_filter_a_single_worker(): void
    {
        $other = User::factory()->worker()->create(['name' => 'Otro Trabajador']);

        $this->actingAs($this->admin)
            ->get('/panel/reports?from=2026-06-01&to=2026-06-07&worker_id='.$this->worker->id)
            ->assertOk()
            // Solo aparece la tarjeta (enlace a PDF) del trabajador filtrado
            ->assertSee("reports/{$this->worker->id}/pdf", false)
            ->assertDontSee("reports/{$other->id}/pdf", false);
    }

    /** Atajo para elegir un mes natural completo en vez de "desde"/"hasta" a mano. */
    public function test_the_month_picker_shortcut_is_available(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel/reports')
            ->assertOk()
            ->assertSee(__('app.reports.pick_month'))
            ->assertSee('id="month-picker"', false)
            ->assertSee('data-month="1"', false)
            ->assertSee('data-month="12"', false);
    }

    public function test_individual_pdf_is_downloadable(): void
    {
        $this->createWeekOfEntries();
        Setting::set('company_name', 'Empresa Test S.L.');

        $response = $this->actingAs($this->admin)
            ->get("/panel/reports/{$this->worker->id}/pdf?from=2026-06-01&to=2026-06-07");

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_collective_zip_is_downloadable(): void
    {
        $this->createWeekOfEntries();
        User::factory()->worker()->create(['name' => 'Segundo Trabajador']);

        $response = $this->actingAs($this->admin)
            ->get('/panel/reports/zip?from=2026-06-01&to=2026-06-07');

        $response->assertOk()
            ->assertDownload();

        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_pdf_requires_a_valid_period(): void
    {
        $this->actingAs($this->admin)
            ->get("/panel/reports/{$this->worker->id}/pdf?from=2026-06-07&to=2026-06-01")
            ->assertSessionHasErrors('to');
    }

    public function test_workers_cannot_access_reports(): void
    {
        $this->actingAs($this->worker)->get('/panel/reports')->assertForbidden();
        $this->actingAs($this->worker)->get("/panel/reports/{$this->worker->id}/pdf?from=2026-06-01&to=2026-06-07")->assertForbidden();
    }

    public function test_the_signed_pdf_omits_the_auto_close_mark_that_the_preview_shows(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 09:00:00',
            'clock_out' => '2026-06-01 17:00:00',
            'closed_automatically' => true,
        ]);

        $mark = __('app.reports.auto_closed_mark');

        // En pantalla el admin necesita saber que lo cerró el cron…
        $this->actingAs($this->admin)
            ->get("/panel/reports?worker_id={$this->worker->id}&from=2026-06-01&to=2026-06-07")
            ->assertOk()
            ->assertSee($mark);

        // …pero el PDF se firma: la hora registrada es la misma y la anotación sobra.
        $html = view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => ['name' => null, 'cif' => null, 'address' => null],
        ])->render();

        $this->assertStringContainsString('17:00', $html);
        $this->assertStringNotContainsString($mark, $html);
    }

    public function test_a_departed_worker_still_appears_for_the_period_they_worked(): void
    {
        $departed = User::factory()->worker()->create(['name' => 'Cesado Pérez', 'active' => false]);
        TimeEntry::factory()->for($departed)->create([
            'clock_in' => '2026-06-02 09:00:00',
            'clock_out' => '2026-06-02 17:00:00',
        ]);

        $this->actingAs($this->admin)
            ->get('/panel/reports?from=2026-06-01&to=2026-06-07')
            ->assertOk()
            ->assertSee('Cesado Pérez')
            ->assertSee(__('app.users.inactive'));
    }

    public function test_a_departed_worker_without_activity_stays_out_of_the_period(): void
    {
        User::factory()->worker()->create(['name' => 'Cesado Pérez', 'active' => false]);

        $this->actingAs($this->admin)
            ->get('/panel/reports?from=2026-06-01&to=2026-06-07')
            ->assertOk()
            ->assertDontSee('Cesado Pérez');
    }
}
