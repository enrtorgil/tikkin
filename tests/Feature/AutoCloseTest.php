<?php

namespace Tests\Feature;

use App\Console\Commands\AutoCloseTimeEntries;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use ReflectionMethod;
use Tests\TestCase;

class AutoCloseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-07-02 23:00:00'));
    }

    public function test_nothing_happens_when_toggles_are_off(): void
    {
        $worker = User::factory()->worker()->create(['max_shift_duration' => 60]);
        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => now()->subHours(10), 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $this->assertTrue($entry->fresh()->isOpen());
    }

    public function test_closes_shifts_exceeding_worker_max_duration(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $worker = User::factory()->worker()->create(['max_shift_duration' => 480]);

        $expired = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 09:00:00', 'clock_out' => null]);
        $recent = TimeEntry::factory()->for(User::factory()->worker()->create(['max_shift_duration' => 480]))
            ->create(['clock_in' => '2026-07-02 22:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $expired->refresh();
        // Cerrado exactamente a las 8h del inicio, no a la hora de ejecución
        $this->assertSame('2026-07-02 17:00:00', $expired->clock_out->format('Y-m-d H:i:s'));
        $this->assertTrue($expired->closed_automatically);

        $this->assertTrue($recent->fresh()->isOpen());
    }

    public function test_max_duration_counts_the_whole_journey_not_each_segment(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $worker = User::factory()->worker()->create(['max_shift_duration' => 480]);

        // Mañana de 5 h cerrada como PAUSA, y la tarde reanudada a las 15:00.
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 09:00:00',
            'clock_out' => '2026-07-02 14:00:00',
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        $afternoon = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 15:00:00',
            'clock_out' => null,
        ]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        // Le quedaban 3 h de las 8 de tope, no 8 enteras: cierra a las 18:00, no a las 23:00.
        // Midiendo por segmento, cada pausa regalaba un ciclo completo.
        $this->assertSame('2026-07-02 18:00:00', $afternoon->fresh()->clock_out->format('Y-m-d H:i:s'));
    }

    public function test_a_shift_closed_by_the_worker_meanwhile_is_not_overwritten(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $worker = User::factory()->worker()->create(['max_shift_duration' => 480]);

        $entry = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 09:00:00',
            'clock_out' => null,
        ]);

        // El cron selecciona los turnos abiertos FUERA de la transacción. Se simula la
        // carrera: el comando ya tiene el turno en memoria como abierto y, entre medias,
        // el trabajador ficha su salida real. Al aplicar el cierre no puede pisarla.
        TimeEntry::where('id', $entry->id)->update([
            'clock_out' => '2026-07-02 22:45:00',
            'end_reason' => TimeEntry::END_SHIFT,
        ]);

        $command = new AutoCloseTimeEntries;
        $close = new ReflectionMethod($command, 'close');
        $applied = $close->invoke($command, $entry, Carbon::parse('2026-07-02 17:00:00'));

        $entry->refresh();
        $this->assertFalse($applied, 'el cierre debe abortar si el turno ya no está abierto');
        $this->assertSame('2026-07-02 22:45:00', $entry->clock_out->format('Y-m-d H:i:s'), 'la salida real manda');
        $this->assertFalse($entry->closed_automatically);
        $this->assertDatabaseCount('time_entry_incidents', 0);
    }

    public function test_auto_close_leaves_a_correctable_incident(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $worker = User::factory()->worker()->create(['max_shift_duration' => 480]);
        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 09:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        // El cierre queda registrado como incidencia aprobada de sistema (sin autor humano)
        $incident = TimeEntryIncident::query()->where('time_entry_id', $entry->id)->firstOrFail();
        $this->assertSame(TimeEntryIncident::ACTION_EDIT, $incident->action);
        $this->assertSame(TimeEntryIncident::STATUS_APPROVED, $incident->status);
        $this->assertNull($incident->created_by);
        $this->assertNull($incident->old_clock_out);
        $this->assertSame('2026-07-02 17:00:00', $incident->new_clock_out->format('Y-m-d H:i:s'));
    }

    public function test_worker_without_own_max_uses_company_default(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        Setting::set('default_max_shift_duration', '600');

        $worker = User::factory()->worker()->create(['max_shift_duration' => null]);
        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 10:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $this->assertSame('2026-07-02 20:00:00', $entry->fresh()->clock_out->format('Y-m-d H:i:s'));
    }

    public function test_closes_shifts_at_auto_close_time(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        $worker = User::factory()->worker()->create(['auto_close_time' => '18:00:00']);

        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 09:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $entry->refresh();
        $this->assertSame('2026-07-02 18:00:00', $entry->clock_out->format('Y-m-d H:i:s'));
        $this->assertTrue($entry->closed_automatically);
    }

    public function test_shift_started_after_close_time_closes_next_day(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        $worker = User::factory()->worker()->create(['auto_close_time' => '18:00:00']);

        // Turno nocturno iniciado ayer a las 20:00 (después de la hora de cierre)
        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-01 20:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $this->assertSame('2026-07-02 18:00:00', $entry->fresh()->clock_out->format('Y-m-d H:i:s'));
    }

    public function test_shift_not_yet_due_stays_open(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        $worker = User::factory()->worker()->create(['auto_close_time' => '23:30:00']);

        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 22:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $this->assertTrue($entry->fresh()->isOpen());
    }

    public function test_both_rules_use_the_earliest_closing_time(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        Setting::set('feature_duracion_maxima', '1');

        $worker = User::factory()->worker()->create([
            'auto_close_time' => '20:00:00',
            'max_shift_duration' => 240, // 4h → 13:00, antes que las 20:00
        ]);

        $entry = TimeEntry::factory()->for($worker)->create(['clock_in' => '2026-07-02 09:00:00', 'clock_out' => null]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $this->assertSame('2026-07-02 13:00:00', $entry->fresh()->clock_out->format('Y-m-d H:i:s'));
    }

    public function test_finalizes_a_hanging_break_after_close_time(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        $worker = User::factory()->worker()->create(['auto_close_time' => '18:00:00']);

        // Pausó a las 14:00 y nunca reanudó; ahora son las 23:00 (pasada la hora de cierre)
        $break = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 09:00:00',
            'clock_out' => '2026-07-02 14:00:00',
            'end_reason' => TimeEntry::END_BREAK,
        ]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        // La pausa colgada se da por finalizada (los tiempos no se tocan)
        $fresh = $break->fresh();
        $this->assertSame(TimeEntry::END_SHIFT, $fresh->end_reason);
        $this->assertSame('2026-07-02 14:00:00', $fresh->clock_out->format('Y-m-d H:i:s'));
    }

    public function test_hanging_break_stays_until_close_time(): void
    {
        Setting::set('feature_cierre_automatico', '1');
        $worker = User::factory()->worker()->create(['auto_close_time' => '23:30:00']);

        $break = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 09:00:00',
            'clock_out' => '2026-07-02 14:00:00',
            'end_reason' => TimeEntry::END_BREAK,
        ]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        // Aún no ha llegado la hora de cierre (23:30) → sigue en pausa
        $this->assertSame(TimeEntry::END_BREAK, $break->fresh()->end_reason);
    }

    public function test_closed_entries_are_untouched(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $worker = User::factory()->worker()->create(['max_shift_duration' => 60]);

        $entry = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-02 08:00:00',
            'clock_out' => '2026-07-02 16:00:00',
        ]);

        $this->artisan('entries:auto-close')->assertSuccessful();

        $fresh = $entry->fresh();
        $this->assertSame('2026-07-02 16:00:00', $fresh->clock_out->format('Y-m-d H:i:s'));
        $this->assertFalse($fresh->closed_automatically);
    }

    public function test_dashboard_shows_duration_alerts_when_feature_enabled(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['max_shift_duration' => 60]);
        TimeEntry::factory()->for($worker)->create(['clock_in' => now()->subHours(3), 'clock_out' => null]);

        $this->actingAs($admin)
            ->get('/panel')
            ->assertOk()
            ->assertSee(__('app.dashboard.over_max_duration'));
    }
}
