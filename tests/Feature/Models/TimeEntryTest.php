<?php

namespace Tests\Feature\Models;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_scope_returns_only_entries_without_clock_out(): void
    {
        $user = User::factory()->worker()->create();
        TimeEntry::factory()->for($user)->create();
        $open = TimeEntry::factory()->for($user)->open()->create();

        $this->assertTrue($open->isOpen());
        $this->assertSame([$open->id], TimeEntry::open()->pluck('id')->all());
    }

    public function test_duration_of_a_closed_entry(): void
    {
        $entry = TimeEntry::factory()->create([
            'clock_in' => '2026-07-01 09:00:00',
            'clock_out' => '2026-07-01 17:30:00',
        ]);

        $this->assertSame(8.5 * 3600, (float) $entry->durationInSeconds());
    }

    public function test_user_open_time_entry_and_is_clocked_in(): void
    {
        $user = User::factory()->worker()->create();

        $this->assertFalse($user->isClockedIn());

        TimeEntry::factory()->for($user)->create();
        $open = TimeEntry::factory()->for($user)->open()->create();

        $this->assertTrue($user->isClockedIn());
        $this->assertTrue($user->openTimeEntry->is($open));
    }

    public function test_admin_correction_records_editor(): void
    {
        $admin = User::factory()->admin()->create();
        $entry = TimeEntry::factory()->create();

        $entry->update(['clock_out' => $entry->clock_in->addHours(8), 'edited_by' => $admin->id]);

        $this->assertTrue($entry->editor->is($admin));
    }
}
