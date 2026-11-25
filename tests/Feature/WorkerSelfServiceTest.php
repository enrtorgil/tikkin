<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->worker = User::factory()->worker()->create();
    }

    private function incidentFor(User $user, string $status = TimeEntryIncident::STATUS_PENDING): TimeEntryIncident
    {
        $entry = TimeEntry::factory()->for($user)->create([
            'clock_in' => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);

        return TimeEntryIncident::create([
            'time_entry_id' => $entry->id,
            'user_id' => $user->id,
            'created_by' => $user->id,
            'action' => TimeEntryIncident::ACTION_EDIT,
            'status' => $status,
            'reason' => 'Olvidé fichar la salida.',
            'old_clock_in' => $entry->clock_in,
            'old_clock_out' => $entry->clock_out,
            'new_clock_in' => $entry->clock_in,
            'new_clock_out' => now()->subDay()->setTime(17, 30),
        ]);
    }

    public function test_a_worker_sees_their_own_incidents(): void
    {
        $this->incidentFor($this->worker);

        $this->actingAs($this->worker)
            ->get(route('clock.incidents'))
            ->assertOk()
            ->assertSee(__('app.clock.incidents_title'))
            ->assertSee('Olvidé fichar la salida.')
            ->assertSee(__('app.incidents.status_pending'));
    }

    public function test_a_worker_never_sees_someone_elses_incidents(): void
    {
        $other = User::factory()->worker()->create();
        $this->incidentFor($other);

        $this->actingAs($this->worker)
            ->get(route('clock.incidents'))
            ->assertOk()
            ->assertDontSee('Olvidé fichar la salida.')
            ->assertSee(__('app.clock.incidents_empty'));
    }

    public function test_the_status_filter_narrows_the_list_beyond_the_current_page(): void
    {
        $this->incidentFor($this->worker, TimeEntryIncident::STATUS_PENDING);
        $approved = $this->incidentFor($this->worker, TimeEntryIncident::STATUS_APPROVED);
        $approved->update(['reason' => 'Corrección ya resuelta.']);

        $this->actingAs($this->worker)
            ->get(route('clock.incidents', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Corrección ya resuelta.')
            ->assertDontSee('Olvidé fichar la salida.');

        $this->actingAs($this->worker)
            ->get(route('clock.incidents', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee(__('app.clock.incidents_empty_filtered'));
    }

    public function test_each_tab_shows_how_many_incidents_it_holds(): void
    {
        $this->incidentFor($this->worker, TimeEntryIncident::STATUS_PENDING);
        $this->incidentFor($this->worker, TimeEntryIncident::STATUS_APPROVED);
        $this->incidentFor($this->worker, TimeEntryIncident::STATUS_APPROVED);

        $this->actingAs($this->worker)
            ->get(route('clock.incidents'))
            ->assertOk()
            // Contra el marcado exacto: la página está llena de dígitos sueltos
            // (clases de Tailwind, fechas) y un assertSee a pelo pasa siempre.
            ->assertSee('<span class="tabular-nums opacity-60">3</span>', false)
            ->assertSee('<span class="tabular-nums opacity-60">2</span>', false)
            ->assertSee('<span class="tabular-nums opacity-60">1</span>', false)
            ->assertSee('<span class="tabular-nums opacity-60">0</span>', false);
    }

    public function test_an_unknown_status_falls_back_to_showing_everything(): void
    {
        $this->incidentFor($this->worker);

        $this->actingAs($this->worker)
            ->get(route('clock.incidents', ['status' => 'nope']))
            ->assertOk()
            ->assertSee('Olvidé fichar la salida.');
    }

    public function test_the_clock_screen_links_to_the_incidents_and_the_calendar(): void
    {
        $this->actingAs($this->worker)
            ->get(route('clock.show'))
            ->assertOk()
            ->assertSee(route('clock.incidents'))
            ->assertSee(route('clock.calendar'))
            ->assertSee(__('app.clock.calendar_title'));
    }

    public function test_a_worker_downloads_their_own_calendar(): void
    {
        Absence::create([
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => now()->startOfYear()->addMonths(7)->toDateString(),
            'end_date' => now()->startOfYear()->addMonths(7)->addDays(10)->toDateString(),
            'created_by' => $this->worker->id,
        ]);

        $response = $this->actingAs($this->worker)->get(route('clock.calendar', ['year' => now()->year]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_an_out_of_range_year_is_rejected(): void
    {
        $this->actingAs($this->worker)
            ->get(route('clock.calendar', ['year' => 1899]))
            ->assertNotFound();
    }

    public function test_both_pages_need_a_session(): void
    {
        $this->get(route('clock.incidents'))->assertRedirect(route('login'));
        $this->get(route('clock.calendar'))->assertRedirect(route('login'));
    }

    public function test_an_admin_calendar_still_works_from_the_panel(): void
    {
        // El PDF lo genera ahora un helper compartido: el panel no debe romperse.
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('panel.absences.calendar', [
            'worker_id' => $this->worker->id,
            'year' => now()->year,
        ]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }
}
