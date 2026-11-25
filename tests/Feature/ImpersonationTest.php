<?php
namespace Tests\Feature;

use App\Models\Absence;
use App\Models\AccessLog;
use App\Models\HoursAdjustment;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Suplantación de identidad: el superadmin actúa como otro usuario para resolver
 * problemas. Lo que se fija aquí es que puede hacerlo Y que todo registro que nazca
 * así queda marcado con quién estaba detrás de verdad.
 */
class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::factory()->superadmin()->create();
        $this->worker     = User::factory()->worker()->create();
        Setting::set('feature_control_turnos', '1');
    }

    public function test_superadmin_can_view_the_app_as_a_worker(): void
    {
        $this->actingAs($this->superadmin)
            ->post(route('panel.impersonate.start', $this->worker))
            ->assertRedirect(route('clock.show'));

        $this->assertSame($this->worker->id, auth()->id());
        $this->assertSame($this->superadmin->id, session('impersonator_id'));

        // Y ve su pantalla de fichaje con el aviso permanente
        $this->get(route('clock.show'))
            ->assertOk()
            ->assertSee(__('app.impersonation.banner', ['name' => $this->worker->name]));
    }

    public function test_impersonating_an_admin_lands_on_the_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin)
            ->post(route('panel.impersonate.start', $admin))
            ->assertRedirect(route('panel.dashboard'));

        $this->assertSame($admin->id, auth()->id());
    }

    public function test_impersonation_can_clock_in_and_leaves_the_real_author_on_the_record(): void
    {
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $this->worker));

        $this->post(route('clock.toggle'))->assertRedirect();

        // El fichaje es del trabajador, pero consta quién lo registró de verdad.
        $entry = TimeEntry::where('user_id', $this->worker->id)->sole();
        $this->assertSame($this->superadmin->id, $entry->impersonated_by);
        $this->assertTrue($entry->wasImpersonated());
        $this->assertTrue($entry->impersonator->is($this->superadmin));
    }

    public function test_clocking_in_while_impersonating_leaves_an_approved_incident(): void
    {
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $this->worker));

        $this->post(route('clock.toggle'))->assertRedirect(); // inicia turno
        $this->post(route('clock.toggle'))->assertRedirect(); // lo finaliza

        // El trabajador no registró nada de esto, así que consta en el libro de
        // incidencias: un alta por el turno y una corrección por el cierre.
        $incidents = TimeEntryIncident::where('user_id', $this->worker->id)->orderBy('id')->get();

        $this->assertCount(2, $incidents);
        $this->assertSame(
            [TimeEntryIncident::ACTION_CREATE, TimeEntryIncident::ACTION_EDIT],
            $incidents->pluck('action')->all(),
        );

        foreach ($incidents as $incident) {
            $this->assertSame(TimeEntryIncident::STATUS_APPROVED, $incident->status, 'la hace un superadmin: nace aprobada');
            $this->assertSame($this->superadmin->id, $incident->created_by);
            $this->assertSame(__('app.incidents.impersonated_clock_reason'), $incident->reason);
        }
    }

    public function test_a_worker_clocking_in_themselves_leaves_no_incident(): void
    {
        $this->actingAs($this->worker)->post(route('clock.toggle'))->assertRedirect();

        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_a_normal_clock_in_carries_no_impersonation_stamp(): void
    {
        $this->actingAs($this->worker)->post(route('clock.toggle'))->assertRedirect();

        $entry = TimeEntry::where('user_id', $this->worker->id)->sole();
        $this->assertNull($entry->impersonated_by);
        $this->assertFalse($entry->wasImpersonated());
    }

    public function test_impersonation_can_write_in_the_panel_and_stamps_the_incident(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);

        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));

        $this->put(route('panel.entries.update', $entry), [
            'clock_in'  => now()->subDay()->setTime(8, 0)->format('Y-m-d H:i'),
            'clock_out' => now()->subDay()->setTime(17, 0)->format('Y-m-d H:i'),
            'reason'    => 'El trabajador avisa de que salió a las 17:00.',
        ])->assertRedirect();

        $this->assertSame('17:00', $entry->fresh()->clock_out->format('H:i'));

        // La incidencia la firma quien de verdad actuó: el superadmin, no el admin
        // cuya identidad estaba usando.
        $incident = TimeEntryIncident::where('time_entry_id', $entry->id)->sole();
        $this->assertSame($this->superadmin->id, $incident->created_by);
        $this->assertSame($this->superadmin->id, $incident->resolved_by);
        $this->assertSame($this->superadmin->id, $incident->impersonated_by);
    }

    public function test_the_incident_register_shows_who_was_really_behind_the_change(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Cliente']);
        $entry = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);

        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));
        $this->put(route('panel.entries.update', $entry), [
            'clock_in'  => now()->subDay()->setTime(8, 0)->format('Y-m-d H:i'),
            'clock_out' => now()->subDay()->setTime(17, 0)->format('Y-m-d H:i'),
            'reason'    => 'Corrección hecha desde soporte.',
        ]);
        $this->delete(route('impersonate.stop'));

        // En el registro de trazabilidad el autor es el superadmin, que es quien
        // pulsó el botón, no «Admin Cliente», cuya identidad solo estaba usando.
        $response = $this->getJson(route('panel.incidents.data') . '?draw=1&start=0&length=25');

        $response->assertOk();
        $author = $response->json('data.0.author');
        $this->assertStringContainsString($this->superadmin->name, $author);
        $this->assertStringNotContainsString('Admin Cliente', $author);
    }

    public function test_reading_is_allowed_while_impersonating(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));

        $this->get(route('panel.dashboard'))->assertOk();
        $this->get(route('panel.users.index'))->assertOk();
        $this->get(route('panel.reports.index'))->assertOk();
    }

    public function test_returning_to_the_real_account_restores_the_superadmin(): void
    {
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $this->worker));
        $this->assertSame($this->worker->id, auth()->id());

        $this->delete(route('impersonate.stop'))->assertRedirect(route('panel.impersonate.index'));

        $this->assertSame($this->superadmin->id, auth()->id());
        $this->assertFalse(session()->has('impersonator_id'));

        // Y vuelve a poder escribir
        $this->patch(route('panel.users.toggleActive', $this->worker))->assertRedirect();
        $this->assertFalse($this->worker->fresh()->active);
    }

    public function test_only_a_superadmin_can_impersonate(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('panel.impersonate.start', $this->worker))
            ->assertForbidden();

        $this->actingAs($admin)->get(route('panel.impersonate.index'))->assertForbidden();
        $this->assertSame($admin->id, auth()->id());
    }

    public function test_a_superadmin_cannot_be_impersonated(): void
    {
        $other = User::factory()->superadmin()->create();

        $this->actingAs($this->superadmin)
            ->post(route('panel.impersonate.start', $other))
            ->assertForbidden();
    }

    public function test_an_inactive_user_cannot_be_impersonated(): void
    {
        $inactive = User::factory()->worker()->create(['active' => false]);

        $this->actingAs($this->superadmin)
            ->post(route('panel.impersonate.start', $inactive))
            ->assertForbidden();
    }

    public function test_impersonation_cannot_be_nested(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));

        // Ya suplantando, no se puede saltar a un tercero (ni volver a empezar).
        $this->post(route('panel.impersonate.start', $this->worker))->assertForbidden();

        $this->assertSame($admin->id, auth()->id());
    }

    public function test_logging_out_while_impersonating_returns_to_the_superadmin(): void
    {
        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $this->worker));

        $this->post(route('logout'))->assertRedirect(route('panel.impersonate.index'));

        $this->assertSame($this->superadmin->id, auth()->id());
        $this->assertFalse(session()->has('impersonator_id'));

        $this->assertSame(
            [AccessLog::IMPERSONATE_START, AccessLog::IMPERSONATE_STOP],
            AccessLog::orderBy('id')->pluck('event')->all(),
        );
    }

    public function test_logging_out_without_impersonating_still_closes_the_session(): void
    {
        $this->actingAs($this->superadmin)->post(route('logout'))->assertRedirect();

        $this->assertGuest();
        $this->assertSame([AccessLog::LOGOUT], AccessLog::pluck('event')->all());
    }

    public function test_stopping_without_impersonating_is_harmless(): void
    {
        $this->actingAs($this->superadmin)
            ->delete(route('impersonate.stop'))
            ->assertRedirect(route('clock.show'));

        $this->assertSame($this->superadmin->id, auth()->id());
    }

    public function test_an_absence_created_while_impersonating_names_the_superadmin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));

        $this->post(route('panel.absences.store'), [
            'user_id' => $this->worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-14',
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertSame($this->superadmin->id, Absence::first()->created_by);
    }

    public function test_a_balance_adjustment_created_while_impersonating_names_the_superadmin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->superadmin)->post(route('panel.impersonate.start', $admin));

        $this->post(route('panel.users.adjustments.store', $this->worker), [
            'date' => now()->toDateString(),
            'hours' => -4,
            'kind' => HoursAdjustment::KIND_PAID,
        ])->assertRedirect(route('panel.users.balance', $this->worker));

        $this->assertSame($this->superadmin->id, HoursAdjustment::first()->created_by);
    }
}
