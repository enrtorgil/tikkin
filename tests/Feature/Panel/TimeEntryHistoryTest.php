<?php
namespace Tests\Feature\Panel;

use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeEntryHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::factory()->admin()->create();
        $this->worker = User::factory()->worker()->create();
    }

    public function test_admin_can_see_history_with_filters(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create(['clock_in' => '2026-06-15 09:00:00', 'clock_out' => '2026-06-15 17:00:00']);
        TimeEntry::factory()->create(['clock_in' => '2026-06-20 09:00:00', 'clock_out' => '2026-06-20 17:00:00']);

        $this->actingAs($this->admin)->get('/panel/entries')->assertOk();

        $response = $this->actingAs($this->admin)->getJson(
            '/panel/entries/data?draw=1&start=0&length=25&worker_id=' . $this->worker->id . '&from=2026-06-01&to=2026-06-30',
        );

        $response->assertOk()->assertJsonPath('recordsFiltered', 1);

        $this->assertStringContainsString($this->worker->name, $response->json('data.0.worker'));
        $this->assertSame($entry->id, $response->json('data.0.id'));
    }

    /** El select de trabajador es para fichar, no para administrar: admins fuera. */
    public function test_the_worker_select_excludes_admins_and_superadmins(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN, 'name' => 'Silvia Super']);
        User::factory()->admin()->create(['name' => 'Andrés Admin']);

        $response = $this->actingAs($this->admin)->get('/panel/entries');

        $response->assertOk();
        $response->assertSee($this->worker->name);
        $response->assertDontSee('Silvia Super');
        $response->assertDontSee('Andrés Admin');
    }

    public function test_correcting_an_entry_creates_an_edit_incident(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => '2026-06-15 09:00:00',
            'clock_out' => '2026-06-15 17:00:00',
        ]);

        $this->actingAs($this->admin)->put("/panel/entries/{$entry->id}", [
            'clock_in'  => '2026-06-15T08:30',
            'clock_out' => '2026-06-15T17:00',
            'reason'    => 'El trabajador olvidó fichar a su hora real de entrada.',
        ])->assertSessionHasNoErrors();

        $entry->refresh();
        $this->assertSame('2026-06-15 08:30:00', $entry->clock_in->format('Y-m-d H:i:s'));
        $this->assertTrue($entry->editor->is($this->admin));

        $incident = TimeEntryIncident::sole();
        $this->assertSame(TimeEntryIncident::ACTION_EDIT, $incident->action);
        $this->assertSame('2026-06-15 09:00:00', $incident->old_clock_in->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-15 08:30:00', $incident->new_clock_in->format('Y-m-d H:i:s'));
        $this->assertTrue($incident->worker->is($this->worker));
        $this->assertTrue($incident->author->is($this->admin));
    }

    public function test_correction_requires_a_reason(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create();

        $this->actingAs($this->admin)->put("/panel/entries/{$entry->id}", [
            'clock_in'  => '2026-06-15T08:30',
            'clock_out' => '2026-06-15T17:00',
        ])->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_clock_out_must_be_after_clock_in(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create();

        $this->actingAs($this->admin)->put("/panel/entries/{$entry->id}", [
            'clock_in'  => '2026-06-15T17:00',
            'clock_out' => '2026-06-15T09:00',
            'reason'    => 'Motivo cualquiera de prueba.',
        ])->assertSessionHasErrors('clock_out');
    }

    public function test_correction_without_changes_is_rejected(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => '2026-06-15 09:00:00',
            'clock_out' => '2026-06-15 17:00:00',
        ]);

        $this->actingAs($this->admin)->put("/panel/entries/{$entry->id}", [
            'clock_in'  => '2026-06-15T09:00',
            'clock_out' => '2026-06-15T17:00',
            'reason'    => 'No cambia nada realmente.',
        ])->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_correction_that_overlaps_another_entry_is_rejected(): void
    {
        // El trabajador ya tiene un fichaje de 09:00 a 12:00
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => '2026-06-15 09:00:00',
            'clock_out' => '2026-06-15 12:00:00',
        ]);
        // Otro de 14:00 a 17:00 que intentamos estirar hacia atrás, pisando el primero
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => '2026-06-15 14:00:00',
            'clock_out' => '2026-06-15 17:00:00',
        ]);

        $this->actingAs($this->admin)->put("/panel/entries/{$entry->id}", [
            'clock_in'  => '2026-06-15T11:00',
            'clock_out' => '2026-06-15T17:00',
            'reason'    => 'Corrección que solapa el fichaje de la mañana.',
        ])->assertSessionHasErrors('clock_in');

        $this->assertSame('14:00', $entry->fresh()->clock_in->format('H:i'));
        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_deleting_an_entry_creates_a_surviving_delete_incident(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => '2026-06-15 09:00:00',
            'clock_out' => '2026-06-15 17:00:00',
        ]);

        $this->actingAs($this->admin)->delete("/panel/entries/{$entry->id}", [
            'reason' => 'Fichaje duplicado por error del terminal.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('time_entries', ['id' => $entry->id]);

        $incident = TimeEntryIncident::sole();
        $this->assertSame(TimeEntryIncident::ACTION_DELETE, $incident->action);
        $this->assertNull($incident->time_entry_id);
        $this->assertSame('2026-06-15 09:00:00', $incident->old_clock_in->format('Y-m-d H:i:s'));
        $this->assertNull($incident->new_clock_in);
        $this->assertTrue($incident->worker->is($this->worker));
    }

    public function test_deletion_requires_a_reason(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create();

        $this->actingAs($this->admin)->delete("/panel/entries/{$entry->id}", [])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('time_entries', ['id' => $entry->id]);
    }

    public function test_incidents_log_is_visible_and_readonly_for_admin(): void
    {
        TimeEntryIncident::create([
            'user_id'      => $this->worker->id,
            'created_by'   => $this->admin->id,
            'action'       => TimeEntryIncident::ACTION_DELETE,
            'reason'       => 'Prueba de registro.',
            'old_clock_in' => '2026-06-15 09:00:00',
        ]);

        $this->actingAs($this->admin)->get('/panel/incidents')->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/panel/incidents/data?draw=1&start=0&length=25')
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonFragment(['reason' => 'Prueba de registro.']);
    }

    public function test_workers_cannot_access_history_or_incidents(): void
    {
        $entry = TimeEntry::factory()->for($this->worker)->create();

        $this->actingAs($this->worker)->get('/panel/entries')->assertForbidden();
        $this->actingAs($this->worker)->put("/panel/entries/{$entry->id}", [])->assertForbidden();
        $this->actingAs($this->worker)->delete("/panel/entries/{$entry->id}", [])->assertForbidden();
        $this->actingAs($this->worker)->get('/panel/incidents')->assertForbidden();
    }
}
