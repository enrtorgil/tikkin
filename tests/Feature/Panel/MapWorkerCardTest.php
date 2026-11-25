<?php

namespace Tests\Feature\Panel;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapWorkerCardTest extends TestCase
{
    use RefreshDatabase;

    /** Un turno abierto cuenta hasta ahora: sin excluirlo daba «1 fichaje - 193 h». */
    public function test_open_shifts_do_not_inflate_the_worked_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create();

        TimeEntry::factory()->for($worker)->create([
            'clock_in' => now()->subDays(8)->setTime(9, 0),
            'clock_out' => now()->subDays(8)->setTime(13, 0),
        ]);
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => now()->subDays(8)->setTime(14, 0),
            'clock_out' => null,
        ]);

        $response = $this->actingAs($admin)->getJson(
            "/panel/map/workers/{$worker->id}?from=".now()->subDays(10)->toDateString().'&to='.now()->toDateString(),
        );

        $response->assertOk();
        $response->assertJsonPath('entries_count', 2);   // el abierto sí es un fichaje
        $response->assertJsonPath('worked', '4h 00m');   // pero no aporta horas
    }

    public function test_the_card_states_the_period_it_is_talking_about(): void
    {
        $admin = User::factory()->admin()->create();
        $worker = User::factory()->worker()->create();

        $this->actingAs($admin)
            ->getJson("/panel/map/workers/{$worker->id}?from=2026-07-01&to=2026-07-15")
            ->assertOk()
            ->assertJsonPath('range', '01/07/2026 – 15/07/2026');
    }
}
