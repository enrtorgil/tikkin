<?php

namespace Tests\Feature;

use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerIncidentRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;

    private TimeEntry $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->worker = User::factory()->worker()->create();
        $this->entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);
    }

    public function test_worker_can_request_an_edit_which_stays_pending(): void
    {
        $response = $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $this->entry->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->subDay()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'proposed_clock_out' => now()->subDay()->setTime(17, 30)->format('Y-m-d H:i:s'),
            'reason' => 'Olvidé fichar la salida y salí a las 17:30.',
        ]);

        $response->assertRedirect();

        $incident = TimeEntryIncident::sole();
        $this->assertSame(TimeEntryIncident::STATUS_PENDING, $incident->status);
        $this->assertSame(TimeEntryIncident::ACTION_EDIT, $incident->action);
        $this->assertTrue($incident->worker->is($this->worker));
        $this->assertTrue($incident->author->is($this->worker));
        $this->assertSame('17:30', $incident->new_clock_out->format('H:i'));

        // El fichaje NO cambia hasta que un admin apruebe
        $this->assertSame('16:00', $this->entry->fresh()->clock_out->format('H:i'));
    }

    public function test_worker_can_request_a_missing_entry(): void
    {
        $response = $this->actingAs($this->worker)->post('/clock/new-entry', [
            'proposed_clock_in' => now()->subDay()->setTime(9, 0)->format('Y-m-d H:i:s'),
            'proposed_clock_out' => now()->subDay()->setTime(13, 0)->format('Y-m-d H:i:s'),
            'reason' => 'Olvidé fichar por completo la mañana del día anterior.',
        ]);

        $response->assertRedirect();

        $incident = TimeEntryIncident::sole();
        $this->assertSame(TimeEntryIncident::ACTION_CREATE, $incident->action);
        $this->assertSame(TimeEntryIncident::STATUS_PENDING, $incident->status);
        $this->assertNull($incident->time_entry_id);
        $this->assertSame('09:00', $incident->new_clock_in->format('H:i'));
        $this->assertSame('13:00', $incident->new_clock_out->format('H:i'));
    }

    public function test_admin_approving_a_create_request_creates_the_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $incident = TimeEntryIncident::create([
            'time_entry_id' => null,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_CREATE,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Olvidé fichar ese día.',
            // Otro día distinto al del fichaje del setUp, para no solapar
            'new_clock_in' => now()->subDays(3)->setTime(9, 0),
            'new_clock_out' => now()->subDays(3)->setTime(13, 0),
        ]);

        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(TimeEntryIncident::STATUS_APPROVED, $incident->status);
        $this->assertNotNull($incident->time_entry_id);

        $entry = TimeEntry::findOrFail($incident->time_entry_id);
        $this->assertTrue($entry->user->is($this->worker));
        $this->assertSame('09:00', $entry->clock_in->format('H:i'));
        $this->assertSame('13:00', $entry->clock_out->format('H:i'));
        $this->assertSame($admin->id, $entry->edited_by);
    }

    public function test_admin_cannot_approve_a_create_request_that_overlaps(): void
    {
        $admin = User::factory()->admin()->create();
        // El fichaje del setUp es de ayer 08:00–16:00; el alta lo pisa
        $incident = TimeEntryIncident::create([
            'time_entry_id' => null,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_CREATE,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Alta que se solapa con un fichaje existente.',
            'new_clock_in' => now()->subDay()->setTime(9, 0),
            'new_clock_out' => now()->subDay()->setTime(13, 0),
        ]);

        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertSessionHasErrors('incident');

        $this->assertSame(TimeEntryIncident::STATUS_PENDING, $incident->fresh()->status);
        $this->assertDatabaseMissing('time_entries', ['clock_in' => now()->subDay()->setTime(9, 0)->format('Y-m-d H:i:s')]);
    }

    public function test_approving_a_request_whose_entry_changed_meanwhile_is_refused(): void
    {
        $admin = User::factory()->admin()->create();

        $incident = TimeEntryIncident::create([
            'time_entry_id' => $this->entry->id,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_EDIT,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Salí a las 17:30.',
            'old_clock_in' => $this->entry->clock_in,
            'old_clock_out' => $this->entry->clock_out,
            'new_clock_in' => $this->entry->clock_in,
            'new_clock_out' => now()->subDay()->setTime(17, 30),
        ]);

        // El admin corrige el fichaje a mano ANTES de resolver la solicitud.
        $corrected = now()->subDay()->setTime(15, 0);
        $this->entry->update(['clock_out' => $corrected]);

        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertSessionHasErrors('incident');

        // Ni se aplica la solicitud obsoleta ni se pierde la corrección del admin.
        $this->assertSame(TimeEntryIncident::STATUS_PENDING, $incident->fresh()->status);
        $this->assertSame($corrected->format('Y-m-d H:i'), $this->entry->fresh()->clock_out->format('Y-m-d H:i'));
    }

    public function test_a_request_already_resolved_cannot_be_approved_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        $incident = TimeEntryIncident::create([
            'time_entry_id' => null,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_CREATE,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Olvidé fichar ese día.',
            'new_clock_in' => now()->subDays(3)->setTime(9, 0),
            'new_clock_out' => now()->subDays(3)->setTime(13, 0),
        ]);

        $this->actingAs($admin)->patch("/panel/incidents/{$incident->id}/approve")->assertRedirect();

        // El segundo admin llega tarde: no puede crear un segundo fichaje idéntico.
        $this->actingAs($other)->patch("/panel/incidents/{$incident->id}/approve")->assertNotFound();

        $this->assertSame(1, TimeEntry::where('user_id', $this->worker->id)
            ->whereDate('clock_in', now()->subDays(3)->toDateString())->count());
    }

    public function test_the_history_marks_a_requested_entry_as_pending_not_corrected(): void
    {
        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $this->entry->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->subDay()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'proposed_clock_out' => now()->subDay()->setTime(17, 30)->format('Y-m-d H:i:s'),
            'reason' => 'Olvidé fichar la salida y salí a las 17:30.',
        ]);

        // Solicitar no es corregir: hasta que el admin resuelva, el fichaje sigue
        // como estaba y lo que consta es que hay una solicitud pendiente.
        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee(__('app.incidents.status_pending'))
            ->assertDontSee(__('app.clock.badge_correction'));
    }

    public function test_the_history_marks_an_applied_correction(): void
    {
        $admin = User::factory()->admin()->create();
        $this->entry->update(['edited_by' => $admin->id]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee(__('app.clock.badge_correction'))
            ->assertDontSee(__('app.incidents.status_pending'));
    }

    public function test_worker_cannot_request_changes_on_someone_elses_entry(): void
    {
        $other = User::factory()->worker()->create();
        $foreign = TimeEntry::factory()->for($other)->create();

        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $foreign->id,
            'type' => 'delete',
            'reason' => 'Este fichaje no es mío.',
        ])->assertNotFound();

        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_duplicate_pending_requests_are_rejected(): void
    {
        $payload = [
            'entry_id' => $this->entry->id,
            'type' => 'delete',
            'reason' => 'Fiché dos veces por error.',
        ];

        $this->actingAs($this->worker)->post('/clock/change-requests', $payload);
        $this->actingAs($this->worker)->post('/clock/change-requests', $payload)
            ->assertSessionHasErrors('entry_id');

        $this->assertDatabaseCount('time_entry_incidents', 1);
    }

    public function test_admin_can_approve_an_edit_request_and_the_entry_is_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $incident = $this->pendingEditRequest();

        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(TimeEntryIncident::STATUS_APPROVED, $incident->status);
        $this->assertTrue($incident->resolver->is($admin));
        $this->assertNotNull($incident->resolved_at);

        $entry = $this->entry->fresh();
        $this->assertSame('17:30', $entry->clock_out->format('H:i'));
        $this->assertSame($admin->id, $entry->edited_by);
    }

    public function test_admin_can_approve_a_delete_request_and_the_incident_survives(): void
    {
        $admin = User::factory()->admin()->create();
        $incident = TimeEntryIncident::create([
            'time_entry_id' => $this->entry->id,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_DELETE,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Fiché por error, no trabajé ese día.',
            'old_clock_in' => $this->entry->clock_in,
            'old_clock_out' => $this->entry->clock_out,
        ]);

        $this->actingAs($admin)->patch("/panel/incidents/{$incident->id}/approve");

        $this->assertDatabaseMissing('time_entries', ['id' => $this->entry->id]);

        $incident->refresh();
        $this->assertSame(TimeEntryIncident::STATUS_APPROVED, $incident->status);
        $this->assertNull($incident->time_entry_id);
        $this->assertNotNull($incident->old_clock_in);
    }

    public function test_admin_can_reject_a_request_and_the_entry_is_untouched(): void
    {
        $admin = User::factory()->admin()->create();
        $incident = $this->pendingEditRequest();

        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/reject")
            ->assertRedirect();

        $this->assertSame(TimeEntryIncident::STATUS_REJECTED, $incident->fresh()->status);
        $this->assertSame('16:00', $this->entry->fresh()->clock_out->format('H:i'));
    }

    public function test_workers_cannot_resolve_requests(): void
    {
        $incident = $this->pendingEditRequest();

        $this->actingAs($this->worker)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertForbidden();
    }

    public function test_resolved_requests_cannot_be_resolved_again(): void
    {
        $admin = User::factory()->admin()->create();
        $incident = $this->pendingEditRequest();

        $this->actingAs($admin)->patch("/panel/incidents/{$incident->id}/reject");
        $this->actingAs($admin)
            ->patch("/panel/incidents/{$incident->id}/approve")
            ->assertNotFound();

        $this->assertSame(TimeEntryIncident::STATUS_REJECTED, $incident->fresh()->status);
    }

    public function test_worker_can_correct_the_start_of_a_shift_still_running(): void
    {
        $open = TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->setTime(9, 5),
            'clock_out' => null,
        ]);

        // El historial ofrece el botón sobre un turno en curso
        $this->actingAs($this->worker)->get('/clock/history')
            ->assertOk()
            ->assertSee('data-open="1"', false);

        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $open->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->setTime(8, 30)->format('Y-m-d H:i:s'),
            'reason' => 'Entré a las 08:30, fiché tarde.',
        ])->assertRedirect();

        $incident = TimeEntryIncident::sole();
        $this->assertTrue($incident->onlyAdjustsStart());
        $this->assertSame('08:30', $incident->new_clock_in->format('H:i'));
        $this->assertNull($incident->new_clock_out);

        // El turno sigue abierto y con su hora original hasta que se apruebe
        $this->assertNull($open->fresh()->clock_out);
        $this->assertSame('09:05', $open->fresh()->clock_in->format('H:i'));
    }

    public function test_a_shift_still_running_cannot_be_closed_through_a_request(): void
    {
        $open = TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->setTime(9, 5),
            'clock_out' => null,
        ]);

        // El formulario no ofrece la salida; un POST a mano tampoco debe colarla
        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $open->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->setTime(8, 30)->format('Y-m-d H:i:s'),
            'proposed_clock_out' => now()->setTime(23, 0)->format('Y-m-d H:i:s'),
            'reason' => 'Intento cerrar el turno desde la solicitud.',
        ])->assertRedirect();

        $this->assertNull(TimeEntryIncident::sole()->new_clock_out);
    }

    public function test_approving_the_start_correction_keeps_the_clock_out_registered_meanwhile(): void
    {
        $admin = User::factory()->admin()->create();
        $open = TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->setTime(9, 5),
            'clock_out' => null,
        ]);

        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $open->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->setTime(8, 30)->format('Y-m-d H:i:s'),
            'reason' => 'Entré a las 08:30, fiché tarde.',
        ]);

        // El trabajador finaliza el turno mientras la solicitud espera: eso ya no
        // la caduca, y aprobarla no puede volver a dejar el fichaje abierto.
        $open->update(['clock_out' => now()->setTime(14, 0), 'end_reason' => TimeEntry::END_SHIFT]);

        $this->actingAs($admin)
            ->patch('/panel/incidents/'.TimeEntryIncident::sole()->id.'/approve')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $entry = $open->fresh();
        $this->assertSame('08:30', $entry->clock_in->format('H:i'));
        $this->assertSame('14:00', $entry->clock_out->format('H:i'));
        $this->assertSame($admin->id, $entry->edited_by);
    }

    public function test_a_start_correction_cannot_swallow_a_previous_entry(): void
    {
        $admin = User::factory()->admin()->create();
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->setTime(8, 0),
            'clock_out' => now()->setTime(9, 0),
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        $open = TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->setTime(9, 5),
            'clock_out' => null,
        ]);

        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $open->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->setTime(8, 30)->format('Y-m-d H:i:s'),
            'reason' => 'Adelanto la entrada sobre un fichaje que ya existe.',
        ]);

        $this->actingAs($admin)
            ->patch('/panel/incidents/'.TimeEntryIncident::sole()->id.'/approve')
            ->assertSessionHasErrors('incident');

        $this->assertSame('09:05', $open->fresh()->clock_in->format('H:i'));
    }

    public function test_a_proposed_start_in_the_future_is_rejected(): void
    {
        $this->actingAs($this->worker)->post('/clock/change-requests', [
            'entry_id' => $this->entry->id,
            'type' => 'edit',
            'proposed_clock_in' => now()->addDay()->format('Y-m-d H:i:s'),
            'reason' => 'Una entrada que todavía no ha ocurrido.',
        ])->assertSessionHasErrors('proposed_clock_in');

        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    private function pendingEditRequest(): TimeEntryIncident
    {
        return TimeEntryIncident::create([
            'time_entry_id' => $this->entry->id,
            'user_id' => $this->worker->id,
            'created_by' => $this->worker->id,
            'action' => TimeEntryIncident::ACTION_EDIT,
            'status' => TimeEntryIncident::STATUS_PENDING,
            'reason' => 'Salí a las 17:30, no a las 16:00.',
            'old_clock_in' => $this->entry->clock_in,
            'old_clock_out' => $this->entry->clock_out,
            'new_clock_in' => $this->entry->clock_in,
            'new_clock_out' => $this->entry->clock_in->copy()->setTime(17, 30),
        ]);
    }
}
