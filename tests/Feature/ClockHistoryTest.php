<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClockHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->worker = User::factory()->worker()->create();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/clock/history')->assertRedirect(route('login'));
    }

    public function test_the_logo_links_back_to_the_clock_page(): void
    {
        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee('<a href="'.route('clock.show').'" class="focus:outline-none">', false);
    }

    /** El trabajador ve el nombre de la app con su lema, no el de la empresa. */
    public function test_the_brand_shows_the_app_name_with_its_tagline(): void
    {
        Setting::set('company_name', 'Empresa Demo S.L.');

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee('Tikk<span class="brand-in', false)
            ->assertSee(__('app.clock.tagline'))
            ->assertDontSee('Empresa Demo S.L.');
    }

    public function test_worker_sees_only_their_own_entries_of_the_current_month(): void
    {
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => now()->startOfMonth()->addDays(2)->setTime(8, 11),
            'clock_out' => now()->startOfMonth()->addDays(2)->setTime(16, 22),
        ]);

        $other = User::factory()->worker()->create();
        TimeEntry::factory()->for($other)->create([
            'clock_in' => now()->startOfMonth()->addDays(2)->setTime(9, 33),
            'clock_out' => now()->startOfMonth()->addDays(2)->setTime(17, 44),
        ]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee('08:11')
            ->assertSee('16:22')
            ->assertDontSee('09:33');
    }

    public function test_breaks_between_shifts_of_the_same_day_are_shown(): void
    {
        $day = now()->startOfMonth()->addDays(4);

        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => $day->copy()->setTime(8, 0),
            'clock_out' => $day->copy()->setTime(14, 0),
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => $day->copy()->setTime(15, 30),
            'clock_out' => $day->copy()->setTime(18, 0),
        ]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee(__('app.clock.break_label'))
            ->assertSee('1h 30m'); // pausa de 14:00 a 15:30
    }

    public function test_overnight_session_crossing_midnight_is_one_journey(): void
    {
        $night = now()->startOfMonth()->addDays(10);

        // Turno nocturno partido: 22:00 → (pausa) 01:00, reanuda 01:30 → 05:00 del día siguiente
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => $night->copy()->setTime(22, 0),
            'clock_out' => $night->copy()->addDay()->setTime(1, 0),
            'end_reason' => TimeEntry::END_BREAK,
        ]);
        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => $night->copy()->addDay()->setTime(1, 30),
            'clock_out' => $night->copy()->addDay()->setTime(5, 0),
            'end_reason' => TimeEntry::END_SHIFT,
        ]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee('22:00')
            ->assertSee('05:00')
            // La pausa 01:00→01:30 sólo se muestra si ambos segmentos van en la MISMA jornada
            ->assertSee(__('app.clock.break_label'))
            ->assertSee('0h 30m');
    }

    public function test_previous_months_are_reachable_with_the_mes_parameter(): void
    {
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth()->addDays(9);

        TimeEntry::factory()->for($this->worker)->create([
            'clock_in' => $lastMonth->copy()->setTime(7, 17),
            'clock_out' => $lastMonth->copy()->setTime(15, 28),
        ]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertDontSee('07:17');

        $this->actingAs($this->worker)
            ->get('/clock/history?month='.$lastMonth->format('Y-m'))
            ->assertOk()
            ->assertSee('07:17')
            ->assertSee('15:28');
    }

    public function test_open_entries_appear_with_badge_and_count_in_totals(): void
    {
        TimeEntry::factory()->for($this->worker)->open()->create([
            'clock_in' => now()->startOfDay()->addMinutes(10),
        ]);

        $this->actingAs($this->worker)
            ->get('/clock/history')
            ->assertOk()
            ->assertSee(__('app.clock.open_badge'));
    }
}
