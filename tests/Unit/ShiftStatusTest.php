<?php

namespace Tests\Unit;

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Estado del roster (En turno / En pausa / Finalizado / Sin fichar). La pausa/fin
 * la declara el trabajador (end_reason); no se infiere. Pura, en memoria: no toca
 * la base de datos.
 */
class ShiftStatusTest extends TestCase
{
    private function user(): User
    {
        return new User;
    }

    private function entry(string $in, ?string $out, string $endReason = TimeEntry::END_SHIFT): TimeEntry
    {
        return new TimeEntry([
            'clock_in' => Carbon::parse($in),
            'clock_out' => $out ? Carbon::parse($out) : null,
            'end_reason' => $out ? $endReason : null,
        ]);
    }

    public function test_open_entry_is_on_shift(): void
    {
        $open = $this->entry('2026-07-08 09:00', null);

        $this->assertSame('open', $this->user()->shiftStatus(Carbon::parse('2026-07-08 10:00'), $open, collect([$open])));
    }

    public function test_no_activity_is_absent(): void
    {
        $this->assertSame('absent', $this->user()->shiftStatus(Carbon::parse('2026-07-08 11:00'), null, collect()));
    }

    public function test_last_entry_closed_as_shift_is_done(): void
    {
        $entries = collect([$this->entry('2026-07-08 09:00', '2026-07-08 17:00', TimeEntry::END_SHIFT)]);

        $this->assertSame('done', $this->user()->shiftStatus(Carbon::parse('2026-07-08 18:00'), null, $entries));
    }

    public function test_last_entry_closed_as_break_is_paused(): void
    {
        $entries = collect([
            $this->entry('2026-07-08 09:00', '2026-07-08 14:00', TimeEntry::END_BREAK),
        ]);

        $this->assertSame('paused', $this->user()->shiftStatus(Carbon::parse('2026-07-08 14:30'), null, $entries));
    }

    public function test_resumed_then_finished_is_done(): void
    {
        // Mañana (pausa) + tarde (fin de jornada): el último manda → finalizado
        $entries = collect([
            $this->entry('2026-07-08 09:00', '2026-07-08 14:00', TimeEntry::END_BREAK),
            $this->entry('2026-07-08 15:00', '2026-07-08 18:00', TimeEntry::END_SHIFT),
        ]);

        $this->assertSame('done', $this->user()->shiftStatus(Carbon::parse('2026-07-08 18:30'), null, $entries));
    }

    public function test_overnight_break_before_dawn_is_paused(): void
    {
        // Empezó el miércoles 22:00, pausa a la 01:00; ahora son las 02:00 del jueves
        $entries = collect([
            $this->entry('2026-07-08 22:00', '2026-07-09 01:00', TimeEntry::END_BREAK),
        ]);

        $this->assertSame('paused', $this->user()->shiftStatus(Carbon::parse('2026-07-09 02:00'), null, $entries));
    }

    public function test_overnight_finished_recently_is_done(): void
    {
        // Turno nocturno cerrado a las 06:00; ahora 07:00 (hace menos de 6 h)
        $entries = collect([
            $this->entry('2026-07-08 22:00', '2026-07-09 06:00', TimeEntry::END_SHIFT),
        ]);

        $this->assertSame('done', $this->user()->shiftStatus(Carbon::parse('2026-07-09 07:00'), null, $entries));
    }

    public function test_activity_older_than_6h_is_absent(): void
    {
        // Terminó ayer por la tarde (hace >6 h): sin actividad de la jornada actual
        $entries = collect([
            $this->entry('2026-07-07 09:00', '2026-07-07 17:00', TimeEntry::END_SHIFT),
        ]);

        $this->assertSame('absent', $this->user()->shiftStatus(Carbon::parse('2026-07-08 10:00'), null, $entries));
    }
}
