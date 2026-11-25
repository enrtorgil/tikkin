<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La tira de ubicaciones es un vistazo al equipo, no al historial de un trabajador:
 * con varias pausas ese día, un solo trabajador llenaba las 12 tarjetas y dejaba
 * fuera al resto.
 */
class DashboardGeolocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_most_recent_location_per_worker_is_shown(): void
    {
        Setting::set('feature_geolocalizacion', '1');
        $admin = User::factory()->admin()->create();
        $flooder = User::factory()->worker()->create(['name' => 'Enrique Torrella']);
        $other = User::factory()->worker()->create(['name' => 'Marta Soler']);

        // Cuatro segmentos del mismo trabajador ese día, todos con ubicación.
        foreach ([18, 14, 10, 8] as $hour) {
            TimeEntry::factory()->for($flooder)->create([
                'clock_in' => today()->setTime($hour, 0),
                'clock_out' => today()->setTime($hour, 30),
                'latitude' => 39.47,
                'longitude' => -0.37,
            ]);
        }

        TimeEntry::factory()->for($other)->create([
            'clock_in' => today()->setTime(9, 0),
            'clock_out' => today()->setTime(9, 30),
            'latitude' => 39.48,
            'longitude' => -0.38,
        ]);

        $response = $this->actingAs($admin)->get('/panel');

        $response->assertOk();
        $response->assertSee('Enrique Torrella');
        $response->assertSee('Marta Soler');

        // Una sola tarjeta para Enrique: la de su fichaje más reciente (18:00), no las 4.
        // Se busca la hora junto a la duración para no chocar con otras horas de la página.
        $response->assertSee('18:00 - 0h 30m', false);
        $response->assertDontSee('14:00 - 0h 30m', false);
        $response->assertDontSee('10:00 - 0h 30m', false);
        $response->assertDontSee('08:00 - 0h 30m', false);
    }

    /**
     * El "más reciente" se compara por fecha+hora completa, no por día natural:
     * un turno nocturno abierto que empezó ayer sigue ganando a uno cerrado hoy
     * a primera hora si su clock_in es posterior.
     */
    public function test_an_open_night_shift_crossing_midnight_still_counts_as_the_most_recent(): void
    {
        Setting::set('feature_geolocalizacion', '1');
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['name' => 'Nuria Nocturna']);

        // Turno normal de ayer por la mañana, ya cerrado.
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => today()->subDay()->setTime(8, 0),
            'clock_out' => today()->subDay()->setTime(16, 0),
            'latitude' => 39.47,
            'longitude' => -0.37,
        ]);

        // Turno nocturno: entró ayer a las 23:50 y sigue en curso (cruza medianoche).
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => today()->subDay()->setTime(23, 50),
            'clock_out' => null,
            'latitude' => 39.47,
            'longitude' => -0.37,
        ]);

        $response = $this->actingAs($admin)->get('/panel');

        $response->assertOk();
        $response->assertSee(__('app.dashboard.since').' 23:50', false);
        $response->assertDontSee('08:00 - 8h 00m', false);
    }
}
