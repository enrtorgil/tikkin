<?php
namespace Tests\Feature;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('feature_control_turnos', '1');
        $this->worker = User::factory()->worker()->create();
    }

    public function test_clock_screen_shows_start_button_when_not_clocked_in(): void
    {
        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertOk()
            ->assertSee(__('app.clock.not_clocked_in'))
            ->assertSee(__('app.clock.start_shift'));
    }

    public function test_toggle_opens_a_shift(): void
    {
        $response = $this->actingAs($this->worker)->post('/clock');

        $response->assertRedirect(route('clock.show'));
        $this->assertDatabaseCount('time_entries', 1);

        $entry = TimeEntry::first();
        $this->assertTrue($entry->isOpen());
        $this->assertTrue($entry->user->is($this->worker));

        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertSee(__('app.clock.clocked_in'))
            ->assertSee(__('app.clock.end_shift'));
    }

    public function test_open_shift_is_detected_even_with_a_newer_closed_entry(): void
    {
        // Regresión: un fichaje CERRADO con entrada posterior (p. ej. añadido o
        // corregido hacia el futuro) no debe tapar al turno realmente abierto
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'  => now()->addHours(2),
            'clock_out' => now()->addHours(4),
        ]);
        TimeEntry::factory()->for($this->worker)->open()->create(['clock_in' => now()->subHour()]);

        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertSee(__('app.clock.clocked_in'))
            ->assertSee(__('app.clock.end_shift'));
    }

    public function test_toggle_closes_the_open_shift(): void
    {
        $open = TimeEntry::factory()->for($this->worker)->open()->create();

        $this->actingAs($this->worker)->post('/clock');

        $this->assertDatabaseCount('time_entries', 1);
        $this->assertFalse($open->fresh()->isOpen());
    }

    public function test_pause_closes_the_shift_as_a_break(): void
    {
        $open = TimeEntry::factory()->for($this->worker)->open()->create();

        $this->actingAs($this->worker)->post('/clock', ['action' => 'pause']);

        $entry = $open->fresh();
        $this->assertFalse($entry->isOpen());
        $this->assertTrue($entry->isBreak());

        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertSee(__('app.clock.on_break'))
            ->assertSee(__('app.clock.resume'));
    }

    public function test_paused_state_shows_time_worked_so_far(): void
    {
        $this->travelTo(Carbon::parse('2026-07-08 15:00:00'));

        // Mañana de 4 h cerrada como pausa (turno sin finalizar)
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => '2026-07-08 09:00:00',
            'clock_out'  => '2026-07-08 13:00:00',
            'end_reason' => TimeEntry::END_BREAK,
        ]);

        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertSee(__('app.clock.on_break'))
            ->assertSee('4:00:00')
            ->assertSee(__('app.clock.worked_so_far'));
    }

    public function test_resume_after_a_break_opens_a_new_shift(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => now()->subHours(3),
            'clock_out'  => now()->subHour(),
            'end_reason' => TimeEntry::END_BREAK,
        ]);

        $this->actingAs($this->worker)->post('/clock', ['action' => 'start']);

        $this->assertSame(2, $this->worker->timeEntries()->count());
        $this->assertTrue($this->worker->openTimeEntry->isOpen());
    }

    public function test_resume_timer_continues_from_already_worked_time(): void
    {
        $this->travelTo(Carbon::parse('2026-07-08 15:00:00'));

        // Mañana trabajada (4 h) + pausa, y turno reanudado a las 14:00
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => '2026-07-08 09:00:00',
            'clock_out'  => '2026-07-08 13:00:00',
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($this->worker)->open()->create(['clock_in' => '2026-07-08 14:00:00']);

        $this->actingAs($this->worker)
            ->get('/clock')
        // El cronómetro arranca desde las 4 h ya trabajadas, no desde 0
            ->assertSee('data-base="14400"', false)
        // Y la etiqueta apunta al inicio real de la jornada (09:00), no al último segmento
            ->assertSee(__('app.clock.shift_started_at', ['time' => '09:00']));
    }

    public function test_new_shift_after_finishing_does_not_resume_previous_time(): void
    {
        $this->travelTo(Carbon::parse('2026-07-08 15:00:00'));

        // Jornada de la mañana FINALIZADA (end_reason = shift), no una pausa
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => '2026-07-08 09:00:00',
            'clock_out'  => '2026-07-08 13:00:00',
            'end_reason' => TimeEntry::END_SHIFT,
        ]);
        // Turno nuevo iniciado a las 14:00
        TimeEntry::factory()->for($this->worker)->open()->create(['clock_in' => '2026-07-08 14:00:00']);

        $this->actingAs($this->worker)
            ->get('/clock')
        // El cronómetro arranca de 0: no suma las 4 h de la jornada ya finalizada
            ->assertSee('data-base="0"', false)
        // Y la etiqueta apunta al inicio del turno nuevo (14:00), no a las 09:00
            ->assertSee(__('app.clock.shift_started_at', ['time' => '14:00']));
    }

    public function test_start_after_finishing_a_shift_is_not_reported_as_resume(): void
    {
        $this->travelTo(Carbon::parse('2026-07-08 15:00:00'));

        // Jornada anterior finalizada hace 2 h
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => '2026-07-08 09:00:00',
            'clock_out'  => '2026-07-08 13:00:00',
            'end_reason' => TimeEntry::END_SHIFT,
        ]);

        $this->actingAs($this->worker)
            ->post('/clock', ['action' => 'start'])
            ->assertSessionHas('status', __('app.clock.clock_in_registered', ['time' => '15:00']));
    }

    public function test_finish_from_a_break_marks_the_last_segment_as_shift_end(): void
    {
        $break = TimeEntry::factory()->for($this->worker)->create([
            'clock_in'   => now()->subHours(3),
            'clock_out'  => now()->subHour(),
            'end_reason' => TimeEntry::END_BREAK,
        ]);

        $this->actingAs($this->worker)->post('/clock', ['action' => 'finish']);

        // No se crea un turno nuevo; el último segmento pasa a fin de jornada
        $this->assertSame(1, $this->worker->timeEntries()->count());
        $this->assertSame(TimeEntry::END_SHIFT, $break->fresh()->end_reason);
    }

    public function test_toggle_only_affects_own_entries(): void
    {
        $other      = User::factory()->worker()->create();
        $othersOpen = TimeEntry::factory()->for($other)->open()->create();

        $this->actingAs($this->worker)->post('/clock');

        $this->assertTrue($othersOpen->fresh()->isOpen());
        $this->assertSame(1, $this->worker->timeEntries()->count());
    }

    public function test_recent_closed_entries_are_limited_to_five(): void
    {
        foreach (range(1, 6) as $daysAgo) {
            TimeEntry::factory()->for($this->worker)->create([
                'clock_in'  => now()->subDays($daysAgo)->setTime(5 + $daysAgo, $daysAgo),
                'clock_out' => now()->subDays($daysAgo)->setTime(14 + $daysAgo, $daysAgo),
            ]);
        }

        // El más reciente (ayer, 06:01) se ve; el sexto más antiguo (11:06) no
        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertSee('06:01')
            ->assertSee('10:05')
            ->assertDontSee('11:06');
    }

    public function test_clocking_is_blocked_when_feature_is_disabled(): void
    {
        Setting::set('feature_control_turnos', '0');

        $this->actingAs($this->worker)
            ->get('/clock')
            ->assertOk()
            ->assertDontSee('INICIAR TURNO')
            ->assertSee('desactivado');

        $this->actingAs($this->worker)->post('/clock');

        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_coordinates_are_saved_when_geolocation_is_enabled(): void
    {
        Setting::set('feature_geolocalizacion', '1');

        $this->actingAs($this->worker)->post('/clock', [
            'latitude'  => '39.4699075',
            'longitude' => '-0.3762881',
        ]);

        $entry = TimeEntry::first();
        $this->assertSame('39.4699075', (string) $entry->latitude);
        $this->assertSame('-0.3762881', (string) $entry->longitude);
    }

    public function test_coordinates_are_discarded_when_geolocation_is_disabled(): void
    {
        Setting::set('feature_geolocalizacion', '0');

        $this->actingAs($this->worker)->post('/clock', [
            'latitude'  => '39.4699075',
            'longitude' => '-0.3762881',
        ]);

        $entry = TimeEntry::first();
        $this->assertNull($entry->latitude);
        $this->assertNull($entry->longitude);
    }

    public function test_the_exit_coordinates_are_saved_when_the_shift_ends(): void
    {
        Setting::set('feature_geolocalizacion', '1');

        $this->actingAs($this->worker)->post('/clock', [
            'latitude' => '39.4699075', 'longitude' => '-0.3762881',
        ]);

        $this->actingAs($this->worker)->post('/clock', [
            'action'   => 'finish',
            'latitude' => '39.4780000', 'longitude' => '-0.3810000',
        ]);

        $entry = TimeEntry::first();
        $this->assertSame('39.4780000', (string) $entry->clock_out_latitude);
        $this->assertSame('-0.3810000', (string) $entry->clock_out_longitude);
    }

    public function test_the_exit_coordinates_are_saved_when_pausing(): void
    {
        Setting::set('feature_geolocalizacion', '1');

        $this->actingAs($this->worker)->post('/clock', [
            'latitude' => '39.4699075', 'longitude' => '-0.3762881',
        ]);

        $this->actingAs($this->worker)->post('/clock', [
            'action'   => 'pause',
            'latitude' => '39.4780000', 'longitude' => '-0.3810000',
        ]);

        $entry = TimeEntry::first();
        $this->assertSame('39.4780000', (string) $entry->clock_out_latitude);
        $this->assertSame('-0.3810000', (string) $entry->clock_out_longitude);
    }

    public function test_every_clock_form_carries_the_location_fields(): void
    {
        Setting::set('feature_geolocalizacion', '1');

        $this->actingAs($this->worker)->post('/clock');
        $html = $this->actingAs($this->worker)->get('/clock')->assertOk()->getContent();

        $this->assertStringContainsString('value="finish"', $html);
        $this->assertStringContainsString('value="pause"', $html);
        $this->assertSame(2, substr_count($html, 'name="latitude"'), 'ambos formularios deben llevar el campo');
    }

    public function test_admin_can_also_clock_in_for_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/clock');

        $this->assertSame(1, $admin->timeEntries()->count());
    }
}
