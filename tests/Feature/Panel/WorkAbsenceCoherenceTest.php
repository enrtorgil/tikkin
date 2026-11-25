<?php

namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\Setting;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Coherencia trabajo ↔ no-trabajo en los DOS sentidos: ni se marca una ausencia sobre
 * horas fichadas, ni se ficha (o se corrige un fichaje) sobre una ausencia registrada.
 * Sin esto el saldo se infla con horas fantasma: la ausencia baja el objetivo del día
 * y el fichaje suma lo trabajado.
 */
class WorkAbsenceCoherenceTest extends TestCase
{
    use RefreshDatabase;

    private function worker(): User
    {
        return User::factory()->worker()->create(['contract_hours' => 8, 'contract_period' => 'day']);
    }

    public function test_worker_on_holiday_cannot_clock_in(): void
    {
        Setting::set('feature_control_turnos', '1');
        $worker = $this->worker();

        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]);

        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start'])
            ->assertRedirect(route('clock.show'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_company_wide_absence_also_blocks_clocking_in(): void
    {
        Setting::set('feature_control_turnos', '1');
        $worker = $this->worker();

        // Festivo antiguo de empresa (user_id null): aplica a todos.
        Absence::create([
            'user_id' => null,
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]);

        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start'])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('time_entries', 0);
    }

    public function test_partial_absence_only_blocks_its_own_time_span(): void
    {
        Setting::set('feature_control_turnos', '1');
        $worker = $this->worker();

        // Permiso de 09:00 a 10:00: fuera de ese tramo sí se puede fichar.
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        Carbon::setTestNow(today()->setTime(9, 30));
        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start'])->assertSessionHas('error');
        $this->assertDatabaseCount('time_entries', 0);

        Carbon::setTestNow(today()->setTime(11, 0));
        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start']);
        $this->assertDatabaseCount('time_entries', 1);

        Carbon::setTestNow();
    }

    public function test_double_submit_of_start_does_not_close_the_new_shift(): void
    {
        Setting::set('feature_control_turnos', '1');
        $worker = $this->worker();

        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start']);
        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start']);

        // Debe seguir habiendo UN turno abierto, no uno cerrado de 0 min.
        $this->assertDatabaseCount('time_entries', 1);
        $this->assertNull(TimeEntry::first()->clock_out);
    }

    public function test_double_submit_of_pause_does_not_create_work(): void
    {
        Setting::set('feature_control_turnos', '1');
        $worker = $this->worker();

        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'start']);
        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'pause']);
        $this->actingAs($worker)->post(route('clock.toggle'), ['action' => 'pause']);

        // La segunda pausa no debe abrir un turno nuevo (la pausa contaría como trabajo).
        $this->assertDatabaseCount('time_entries', 1);
        $this->assertSame(TimeEntry::END_BREAK, TimeEntry::first()->end_reason);
    }

    public function test_admin_correction_cannot_place_an_entry_over_an_absence(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = $this->worker();

        $entry = TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-06 08:00:00',
            'clock_out' => '2026-07-06 16:00:00',
        ]);

        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_SICK,
            'start_date' => '2026-07-07',
            'end_date' => '2026-07-07',
        ]);

        // Mover el fichaje al día de la baja debe rechazarse.
        $this->actingAs($admin)->put("/panel/entries/{$entry->id}", [
            'clock_in' => '2026-07-07 08:00',
            'clock_out' => '2026-07-07 16:00',
            'reason' => 'Movido por error al día de baja',
        ])->assertSessionHasErrors('clock_in');

        $this->assertSame('2026-07-06', $entry->fresh()->clock_in->toDateString());
    }

    public function test_overnight_entry_blocks_an_absence_on_the_day_it_ends(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = $this->worker();

        // Turno nocturno: entra el 6 a las 22:00 y sale el 7 a las 06:00.
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-07-06 22:00:00',
            'clock_out' => '2026-07-07 06:00:00',
        ]);

        // Un permiso el día 7 de 02:00 a 04:00 cae sobre horas realmente trabajadas.
        $this->actingAs($admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-07',
            'start_time' => '02:00',
            'end_time' => '04:00',
        ])->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('absences', 0);
    }

    public function test_an_open_shift_does_not_block_a_future_absence(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = $this->worker();

        // Turno abierto ahora: no debe tratarse como infinito.
        TimeEntry::factory()->for($worker)->open()->create();

        $this->actingAs($admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => today()->addMonth()->toDateString(),
            'end_date' => today()->addMonth()->addDays(4)->toDateString(),
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertDatabaseCount('absences', 1);
    }
}
