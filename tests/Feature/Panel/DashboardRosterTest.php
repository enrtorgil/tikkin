<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El estado del personal habla de la JORNADA, igual que la pantalla del
 * trabajador. Midiendo solo el turno abierto, tras una pausa el panel decía
 * "desde las 09:35 - 5 min" mientras el trabajador veía "desde las 08:30".
 */
class DashboardRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_row_counts_the_whole_session_not_just_the_last_segment(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['name' => 'Ana Jornada']);

        // Entró a las 08:30, pausó a las 09:30 y reanudó a las 09:35
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => today()->setTime(8, 30),
            'clock_out' => today()->setTime(9, 30),
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => today()->setTime(9, 35),
            'clock_out' => null,
        ]);

        $response = $this->actingAs($admin)->get('/panel');

        $response->assertOk();
        // Inicio de jornada, no de la reanudación
        $response->assertSee(__('app.dashboard.since').' 08:30', false);
        $response->assertDontSee(__('app.dashboard.since').' 09:35', false);
        // El cronómetro arranca con la hora ya trabajada antes de la pausa
        $response->assertSee('data-start="'.today()->setTime(9, 35)->timestamp.'" data-base="3600"', false);
    }

    /** Con un día pasado, la lista cuadra con las tarjetas en vez de enseñar el estado de hoy. */
    public function test_a_past_day_lists_who_clocked_in_that_day(): void
    {
        $admin = User::factory()->admin()->create();
        $worked = User::factory()->worker()->create(['name' => 'Ana Trabajó']);
        User::factory()->worker()->create(['name' => 'Bea Faltó']);
        $day = today()->subDays(3);

        TimeEntry::factory()->for($worked)->create([
            'clock_in' => $day->copy()->setTime(8, 0),
            'clock_out' => $day->copy()->setTime(15, 0),
        ]);
        TimeEntry::factory()->for($worked)->create([
            'clock_in' => today()->setTime(8, 0),
            'clock_out' => null,
        ]);

        $roster = $this->actingAs($admin)->get('/panel?day='.$day->toDateString())->assertOk()->viewData('roster');

        $this->assertSame('done', $roster->firstWhere('name', 'Ana Trabajó')->status);
        $this->assertSame(7 * 3600, $roster->firstWhere('name', 'Ana Trabajó')->todaySeconds);
        $this->assertSame('absent', $roster->firstWhere('name', 'Bea Faltó')->status);
    }

    public function test_max_duration_alert_counts_the_session_like_auto_close(): void
    {
        Setting::set('feature_duracion_maxima', '1');
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create(['max_shift_duration' => 120]);

        // 110 min antes de la pausa + 20 min desde la reanudación = 130 > 120.
        // Por segmento (20 min) no habría aviso, pero el cron ya lo habría cerrado.
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => now()->subMinutes(150),
            'clock_out' => now()->subMinutes(40),
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => now()->subMinutes(20),
            'clock_out' => null,
        ]);

        $this->actingAs($admin)
            ->get('/panel')
            ->assertOk()
            ->assertSee(__('app.dashboard.over_max_duration'));
    }
}
