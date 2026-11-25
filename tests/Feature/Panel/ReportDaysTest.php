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

/**
 * El informe se lee día a día. Antes cada tramo era una fila suelta, así que un día
 * con pausa salía partido en dos sin total, y un día de vacaciones no aparecía: no
 * se distinguía «no vino» de «estaba de permiso».
 */
class ReportDaysTest extends TestCase
{
    use RefreshDatabase;

    private const COMPANY = ['name' => 'Empresa Test S.L.', 'cif' => 'B12345678', 'address' => 'Calle Falsa 1'];

    private User $admin;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->worker = User::factory()->worker()->create(['name' => 'Ana Jornada']);
    }

    public function test_a_day_groups_its_segments_with_the_break_between_them(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 08:00:00',
            'clock_out' => '2026-06-01 12:00:00',
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 13:00:00',
            'clock_out' => '2026-06-01 17:00:00',
        ]);

        $days = (new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')))->days();

        $this->assertCount(1, $days);
        $this->assertCount(2, $days[0]['segments']);
        $this->assertSame(8 * 3600, $days[0]['workedSeconds']);
        $this->assertSame(3600, $days[0]['breakSeconds']);
    }

    /** Un hueco largo son dos jornadas del mismo día, no una pausa. */
    public function test_a_gap_over_six_hours_is_not_counted_as_a_break(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 06:00:00',
            'clock_out' => '2026-06-01 08:00:00',
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 21:00:00',
            'clock_out' => '2026-06-01 23:00:00',
        ]);

        $days = (new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')))->days();

        $this->assertSame(0, $days[0]['breakSeconds']);
        $this->assertSame(4 * 3600, $days[0]['workedSeconds']);
    }

    public function test_days_without_entries_appear_when_there_is_an_absence(): void
    {
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-03',
        ]);

        $days = (new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')))->days();

        // Los dos días de vacaciones, cada uno en su fecha
        $this->assertCount(2, $days);
        $this->assertSame('2026-06-02', $days[0]['date']->toDateString());
        $this->assertSame('2026-06-03', $days[1]['date']->toDateString());
        $this->assertCount(1, $days[0]['absences']);
    }

    /** Los festivos de empresa (`user_id` null) también son del trabajador. */
    public function test_company_wide_absences_are_included(): void
    {
        Absence::create([
            'user_id' => null,
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-01',
        ]);

        $days = (new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')))->days();

        $this->assertCount(1, $days);
        $this->assertSame(Absence::TYPE_HOLIDAY, $days[0]['absences'][0]->type);
    }

    public function test_an_absence_starting_before_the_range_only_shows_its_days_inside(): void
    {
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-05-28',
            'end_date' => '2026-06-02',
        ]);

        $days = (new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')))->days();

        $this->assertSame(['2026-06-01', '2026-06-02'], array_map(
            fn (array $day) => $day['date']->toDateString(),
            $days,
        ));
    }

    public function test_the_detailed_pdf_shows_the_absence_on_its_day(): void
    {
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-02',
        ]);

        $html = view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
            'detailed' => true,
        ])->render();

        $this->assertStringContainsString('02/06/2026', $html);
        $this->assertStringContainsString(__('app.absences.types.holiday'), $html);
        $this->assertStringContainsString(__('app.absences.subtypes.national'), $html);
    }

    public function test_the_summary_pdf_has_one_row_per_day(): void
    {
        foreach (['08:00' => '12:00', '13:00' => '17:00'] as $in => $out) {
            TimeEntry::factory()->for($this->worker)->create([
                'clock_in' => "2026-06-01 {$in}:00",
                'clock_out' => "2026-06-01 {$out}:00",
            ]);
        }

        $html = $this->renderPdf(detailed: false);

        // Primera entrada y última salida del día, con su pausa y su total
        $this->assertStringContainsString('08:00', $html);
        $this->assertStringContainsString('17:00', $html);
        $this->assertStringNotContainsString('12:00', $html);
    }

    /**
     * Sin las ausencias, los totales del resumido descontaban horas que el
     * documento no explicaba.
     */
    public function test_the_summary_pdf_shows_absences_on_their_day(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 08:00:00',
            'clock_out' => '2026-06-01 14:00:00',
        ]);

        // Permiso de horas en un día trabajado y festivo en un día sin fichajes
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-01',
            'start_time' => '15:00',
            'end_time' => '17:00',
        ]);
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-02',
        ]);

        $html = $this->renderPdf(detailed: false);

        $this->assertStringContainsString(__('app.absences.types.leave').' 15:00–17:00', $html);
        $this->assertStringContainsString('2 '.__('app.reports.hours_suffix'), $html);
        $this->assertStringContainsString('02/06/2026', $html);
        $this->assertStringContainsString(__('app.absences.subtypes.national'), $html);
    }

    /** Solo se firma el registro de jornada; el resumido es de gestión. */
    public function test_only_the_detailed_pdf_has_signatures(): void
    {
        $this->assertStringContainsString(__('app.reports.worker_signature'), $this->renderPdf(detailed: true));
        $this->assertStringNotContainsString(__('app.reports.worker_signature'), $this->renderPdf(detailed: false));
    }

    private function renderPdf(bool $detailed): string
    {
        return view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
            'detailed' => $detailed,
        ])->render();
    }

    /**
     * Sin la fecha, un nocturno muestra una salida aparentemente anterior a su
     * entrada («22:00 → 06:00»), y con un turno de varios días el total no cuadra
     * con nada de lo que se lee en la fila.
     */
    public function test_an_exit_on_another_day_shows_its_date(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 22:00:00',
            'clock_out' => '2026-06-02 06:00:00',
        ]);

        foreach ([true, false] as $detailed) {
            $html = view('panel.reports.pdf', [
                'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
                'company' => self::COMPANY,
                'detailed' => $detailed,
            ])->render();

            $this->assertStringContainsString('02/06/2026 06:00', $html);
        }
    }

    /** Una salida del mismo día no arrastra la fecha: sería ruido en cada fila. */
    public function test_a_same_day_exit_shows_only_the_time(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 09:00:00',
            'clock_out' => '2026-06-01 17:00:00',
        ]);

        $html = view('panel.reports.pdf', [
            'report' => new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-07')),
            'company' => self::COMPANY,
            'detailed' => false,
        ])->render();

        $this->assertStringContainsString('>17:00<', $html);
        $this->assertStringNotContainsString('01/06/2026 17:00', $html);
    }

    public function test_a_whole_month_range_names_the_month_in_the_title(): void
    {
        $report = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30'));

        $this->assertSame('junio 2026', $report->monthLabel());

        $partial = new WorkerReport($this->worker, Carbon::parse('2026-06-01'), Carbon::parse('2026-06-15'));

        $this->assertNull($partial->monthLabel());
    }

    /**
     * Un turno que viene del período anterior deja días de este cubiertos, y sus
     * horas computan donde empezó. Se avisa en pantalla, pero NO en el PDF: ahí solo
     * va el registro, como con el resto de avisos de gestión.
     */
    public function test_a_shift_carried_over_from_before_the_range_is_flagged_on_screen_only(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-28 09:00:00',
            'clock_out' => '2026-07-03 10:00:00',
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-07-01'), Carbon::parse('2026-07-31'));

        // No suma horas aquí: pertenecen a junio
        $this->assertSame(0.0, $report->workedHours());
        $this->assertCount(1, $report->carriedOverEntries());

        $this->actingAs($this->admin)
            ->get("/panel/reports?worker_id={$this->worker->id}&from=2026-07-01&to=2026-07-31")
            ->assertOk()
            ->assertSee('28/06/2026 09:00')
            ->assertSee('03/07/2026 10:00');

        foreach ([true, false] as $detailed) {
            $html = view('panel.reports.pdf', [
                'report' => $report,
                'company' => self::COMPANY,
                'detailed' => $detailed,
            ])->render();

            $this->assertStringNotContainsString('28/06/2026 09:00', $html);
        }
    }

    public function test_a_shift_inside_the_range_is_not_reported_as_carried_over(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-07-02 09:00:00',
            'clock_out' => '2026-07-02 17:00:00',
        ]);

        $report = new WorkerReport($this->worker, Carbon::parse('2026-07-01'), Carbon::parse('2026-07-31'));

        $this->assertCount(0, $report->carriedOverEntries());
        $this->assertSame(8.0, $report->workedHours());
    }

    /** El ZIP puede salir en las dos versiones; el nombre distingue cuál es. */
    public function test_the_zip_can_be_downloaded_in_either_variant(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => '2026-06-01 09:00:00',
            'clock_out' => '2026-06-01 17:00:00',
        ]);

        $suffix = str(__('app.reports.simple_suffix'))->slug('_');

        $detailed = $this->actingAs($this->admin)->get('/panel/reports/zip?from=2026-06-01&to=2026-06-30');
        $detailed->assertOk();
        $this->assertStringNotContainsString($suffix, $detailed->headers->get('content-disposition'));

        $simple = $this->actingAs($this->admin)->get('/panel/reports/zip?from=2026-06-01&to=2026-06-30&variant=simple');
        $simple->assertOk();
        $this->assertStringContainsString($suffix, $simple->headers->get('content-disposition'));
    }

    public function test_the_summary_variant_is_downloadable_and_named_apart(): void
    {
        Setting::set('company_name', 'Empresa Test S.L.');

        $response = $this->actingAs($this->admin)
            ->get("/panel/reports/{$this->worker->id}/pdf?from=2026-06-01&to=2026-06-30&variant=simple");

        $response->assertOk();
        $this->assertStringContainsString(
            str(__('app.reports.simple_suffix'))->slug('_'),
            $response->headers->get('content-disposition'),
        );
    }
}
