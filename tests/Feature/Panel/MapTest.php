<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mapa de fichajes geolocalizados: un turno se aplana a dos eventos (entrada y
 * salida), cada uno con su propia posición.
 */
class MapTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->worker = User::factory()->worker()->create(['name' => 'Álvaro Ríos']);
        Setting::set('feature_geolocalizacion', '1');
        Setting::set('feature_control_turnos', '1');
    }

    public function test_a_shift_becomes_a_clock_in_and_a_clock_out_event(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
            'latitude' => 39.4699000,
            'longitude' => -0.3763000,
            'clock_out_latitude' => 39.4750000,
            'clock_out_longitude' => -0.3800000,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('panel.map.data', [
            'from' => now()->subDays(2)->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()->assertJsonPath('total', 2);

        $events = collect($response->json('events'));
        $this->assertSame(['out', 'in'], $events->pluck('type')->all(), 'el más reciente primero');
        $this->assertSame(39.4699, $events->firstWhere('type', 'in')['latitude']);
        $this->assertSame(39.475, $events->firstWhere('type', 'out')['latitude']);
        $this->assertSame('Álvaro Ríos', $events->first()['worker']);
    }

    public function test_an_open_shift_only_produces_the_clock_in(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subHours(2),
            'clock_out' => null,
            'latitude' => 39.47,
            'longitude' => -0.37,
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('panel.map.data', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('events.0.type', 'in');
    }

    public function test_entries_without_coordinates_still_count_in_the_list(): void
    {
        // Se quedan fuera del mapa pero el total tiene que cuadrar con lo registrado.
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subDay()->setTime(9, 0),
            'clock_out' => now()->subDay()->setTime(17, 0),
            'latitude' => null,
            'longitude' => null,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('panel.map.data', [
            'from' => now()->subDays(2)->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()->assertJsonPath('total', 2);
        $this->assertNull($response->json('events.0.latitude'));
    }

    public function test_the_type_filter_splits_clock_ins_from_clock_outs(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);

        $range = ['from' => now()->subDays(2)->toDateString(), 'to' => now()->toDateString()];

        $this->actingAs($this->admin)
            ->getJson(route('panel.map.data', $range + ['type' => 'in']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('events.0.type', 'in');

        $this->actingAs($this->admin)
            ->getJson(route('panel.map.data', $range + ['type' => 'out']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('events.0.type', 'out');
    }

    public function test_the_worker_filter_only_returns_their_events(): void
    {
        $other = User::factory()->worker()->create();

        TimeEntry::factory()->for($this->worker)->create(['clock_in' => now()->subDay(), 'clock_out' => now()->subDay()->addHours(8)]);
        TimeEntry::factory()->for($other)->create(['clock_in' => now()->subDay(), 'clock_out' => now()->subDay()->addHours(8)]);

        $this->actingAs($this->admin)
            ->getJson(route('panel.map.data', [
                'worker_id' => $this->worker->id,
                'from' => now()->subDays(2)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('events.0.user_id', $this->worker->id);
    }

    public function test_the_worker_summary_covers_the_filtered_range(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subDay()->setTime(8, 0),
            'clock_out' => now()->subDay()->setTime(16, 0),
        ]);
        // Fuera del rango: no debe contar.
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->subMonths(3),
            'clock_out' => now()->subMonths(3)->addHours(8),
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('panel.map.worker', [
                'user' => $this->worker,
                'from' => now()->subDays(2)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertJsonPath('name', 'Álvaro Ríos')
            ->assertJsonPath('entries_count', 1)
            ->assertJsonPath('days', 1)
            ->assertJsonPath('worked', '8h 00m');
    }

    public function test_clocking_out_records_where_the_worker_left(): void
    {
        // El navegador ya mandaba la posición al salir; antes el servidor la tiraba.
        $this->actingAs($this->worker)->post(route('clock.toggle'), [
            'action' => 'start', 'latitude' => '39.4699000', 'longitude' => '-0.3763000',
        ]);

        $this->actingAs($this->worker)->post(route('clock.toggle'), [
            'action' => 'finish', 'latitude' => '39.4750000', 'longitude' => '-0.3800000',
        ]);

        $entry = TimeEntry::where('user_id', $this->worker->id)->sole();

        $this->assertSame('39.4699000', $entry->latitude);
        $this->assertSame('39.4750000', $entry->clock_out_latitude);
        $this->assertSame('-0.3800000', $entry->clock_out_longitude);
    }

    public function test_coordinates_are_ignored_when_geolocation_is_off(): void
    {
        Setting::set('feature_geolocalizacion', '0');

        $this->actingAs($this->worker)->post(route('clock.toggle'), [
            'action' => 'start', 'latitude' => '39.4699000', 'longitude' => '-0.3763000',
        ]);
        $this->actingAs($this->worker)->post(route('clock.toggle'), [
            'action' => 'finish', 'latitude' => '39.4750000', 'longitude' => '-0.3800000',
        ]);

        $entry = TimeEntry::where('user_id', $this->worker->id)->sole();

        $this->assertNull($entry->latitude);
        $this->assertNull($entry->clock_out_latitude);
    }

    public function test_a_worker_cannot_reach_the_map(): void
    {
        $this->actingAs($this->worker)->get(route('panel.map.index'))->assertForbidden();
        $this->actingAs($this->worker)->getJson(route('panel.map.data'))->assertForbidden();
    }

    public function test_admin_can_open_the_map_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('panel.map.index'))
            ->assertOk()
            ->assertSee(__('app.map.title'))
            ->assertSee('Álvaro Ríos');
    }
}
