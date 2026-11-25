<?php

namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsenceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_index_renders(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel/absences')
            ->assertOk()
            ->assertSee(__('app.absences.title'));
    }

    public function test_create_and_edit_forms_render(): void
    {
        $worker = User::factory()->worker()->create();
        $absence = Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-01-06',
            'end_date' => '2026-01-06',
        ]);

        $this->actingAs($this->admin)->get('/panel/absences/create')
            ->assertOk()
            ->assertSee(__('app.absences.subtype'));

        $this->actingAs($this->admin)->get("/panel/absences/{$absence->id}/edit")
            ->assertOk()
            ->assertSee(__('app.absences.subtypes.national'));
    }

    public function test_admin_can_create_a_worker_absence(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-15',
            'note' => 'Verano',
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertDatabaseHas('absences', [
            'user_id' => $worker->id,
            'type' => 'vacation',
            'subtype' => 'personal',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_single_day_absence_can_omit_end_date(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-08-05',
            // 'end_date' omitido → mismo día
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertDatabaseHas('absences', [
            'user_id' => $worker->id,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
        ]);
    }

    public function test_absence_over_worked_hours_is_rejected(): void
    {
        $worker = User::factory()->worker()->create();
        TimeEntry::factory()->for($worker)->create([
            'clock_in' => '2026-08-20 08:00:00',
            'clock_out' => '2026-08-20 16:00:00',
        ]);

        // No se puede marcar una ausencia sobre un día con fichajes.
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-08-20',
        ])->assertSessionHasErrors('start_date');

        $this->assertDatabaseMissing('absences', ['user_id' => $worker->id, 'start_date' => '2026-08-20']);
    }

    public function test_company_wide_absence_fans_out_to_active_workers(): void
    {
        $a = User::factory()->worker()->create();
        $b = User::factory()->worker()->create();
        $inactive = User::factory()->worker()->create(['active' => false]);

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => '', // Toda la empresa
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-12-25',
            'end_date' => '2026-12-25',
        ])->assertRedirect(route('panel.absences.index'));

        // Una ausencia por cada trabajador ACTIVO; sin fila "toda la empresa" (null)
        $this->assertDatabaseHas('absences', ['user_id' => $a->id, 'type' => 'holiday']);
        $this->assertDatabaseHas('absences', ['user_id' => $b->id, 'type' => 'holiday']);
        $this->assertDatabaseMissing('absences', ['user_id' => $inactive->id]);
        $this->assertDatabaseMissing('absences', ['user_id' => null]);
        $this->assertSame(2, Absence::whereNotNull('user_id')->count());
    }

    public function test_fan_out_skips_workers_with_an_existing_conflict(): void
    {
        $free = User::factory()->worker()->create();
        $busy = User::factory()->worker()->create();
        Absence::create(['user_id' => $busy->id, 'type' => Absence::TYPE_VACATION, 'start_date' => '2026-12-25', 'end_date' => '2026-12-25']);

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => '',
            'type' => Absence::TYPE_HOLIDAY,
            'subtype' => Absence::SUBTYPE_NATIONAL,
            'start_date' => '2026-12-25',
            'end_date' => '2026-12-25',
        ])->assertRedirect(route('panel.absences.index'));

        // $free recibe el festivo; $busy se omite (ya tenía vacaciones ese día)
        $this->assertDatabaseHas('absences', ['user_id' => $free->id, 'type' => 'holiday']);
        $this->assertDatabaseMissing('absences', ['user_id' => $busy->id, 'type' => 'holiday']);
        $this->assertSame(1, Absence::where('user_id', $busy->id)->count());
    }

    public function test_editing_an_absence_requires_a_specific_worker(): void
    {
        $worker = User::factory()->worker()->create();
        $absence = Absence::create(['user_id' => $worker->id, 'type' => Absence::TYPE_VACATION, 'start_date' => '2026-08-01', 'end_date' => '2026-08-05']);

        $this->actingAs($this->admin)->put("/panel/absences/{$absence->id}", [
            'user_id' => '', // "Toda la empresa" no vale al editar
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-05',
        ])->assertSessionHasErrors('user_id');
    }

    public function test_admin_can_create_a_partial_hourly_absence(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
            'start_time' => '12:00',
            'end_time' => '14:00',
        ])->assertRedirect(route('panel.absences.index'));

        $absence = Absence::where('user_id', $worker->id)->firstOrFail();
        $this->assertTrue($absence->isPartial());
        $this->assertSame(2.0, $absence->partialHours());
    }

    public function test_partial_absence_requires_both_times(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
            'start_time' => '12:00', // falta end_time
        ])->assertSessionHasErrors('end_time');
    }

    public function test_multi_day_absence_ignores_any_times(): void
    {
        $worker = User::factory()->worker()->create();

        // Rango de varios días: las horas se descartan (queda de día completo)
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_SICK,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-03',
            'start_time' => '12:00',
            'end_time' => '14:00',
        ])->assertRedirect(route('panel.absences.index'))->assertSessionHasNoErrors();

        $absence = Absence::firstOrFail();
        $this->assertNull($absence->start_time);
        $this->assertNull($absence->end_time);
        $this->assertFalse($absence->isPartial());
    }

    public function test_overlapping_absence_for_same_worker_is_rejected(): void
    {
        $worker = User::factory()->worker()->create();
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
        ]);

        // Un permiso dentro de esas vacaciones → solape
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
        ])->assertSessionHasErrors('start_date');

        $this->assertSame(1, Absence::where('user_id', $worker->id)->count());
    }

    public function test_worker_absence_can_coincide_with_company_holiday(): void
    {
        $worker = User::factory()->worker()->create();
        Absence::create(['user_id' => null, 'type' => Absence::TYPE_HOLIDAY, 'start_date' => '2026-08-15', 'end_date' => '2026-08-15']);

        // Vacaciones que incluyen el festivo → permitido (ámbitos distintos)
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-20',
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertDatabaseHas('absences', ['user_id' => $worker->id, 'type' => 'vacation']);
    }

    public function test_two_non_overlapping_partial_absences_same_day_are_allowed(): void
    {
        $worker = User::factory()->worker()->create();
        Absence::create([
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-08-05', 'end_date' => '2026-08-05',
            'start_time' => '09:00', 'end_time' => '10:00',
        ]);

        // Otro permiso el mismo día pero a otra hora → permitido (no solapan)
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id, 'type' => Absence::TYPE_LEAVE, 'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-08-05', 'end_date' => '2026-08-05',
            'start_time' => '16:00', 'end_time' => '17:00',
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertSame(2, Absence::where('user_id', $worker->id)->count());
    }

    public function test_validation_message_uses_localized_field_name(): void
    {
        $this->app->setLocale('es');
        $worker = User::factory()->worker()->create();

        $this->from(route('panel.absences.create'))->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
            'start_time' => '12:00', // falta end_time
        ])->assertSessionHasErrors('end_time');

        $this->assertStringContainsString('Hora fin', session('errors')->first('end_time'));
    }

    public function test_end_date_before_start_is_rejected(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-01',
        ])->assertSessionHasErrors('end_date');
    }

    public function test_admin_can_delete_an_absence(): void
    {
        $absence = Absence::create([
            'type' => Absence::TYPE_HOLIDAY,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-01',
        ]);

        $this->actingAs($this->admin)->delete("/panel/absences/{$absence->id}")->assertRedirect();

        $this->assertDatabaseMissing('absences', ['id' => $absence->id]);
    }

    public function test_workers_cannot_access_absences(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/panel/absences')->assertForbidden();
        $this->actingAs($worker)->get('/panel/absences/data')->assertForbidden();
    }

    public function test_the_table_shows_the_hours_of_a_partial_absence(): void
    {
        $worker = User::factory()->worker()->create();
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-10',
            'start_time' => '12:00',
            'end_time' => '14:00',
        ]);

        $range = $this->actingAs($this->admin)
            ->getJson('/panel/absences/data?draw=1&start=0&length=10')
            ->json('data.0.range');

        $this->assertStringContainsString('12:00', $range);
        $this->assertStringNotContainsString(__('app.absences.all_day'), $range);
    }

    public function test_vacation_is_forced_to_full_day_even_if_times_are_sent(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-05',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])->assertRedirect(route('panel.absences.index'));

        $absence = Absence::firstOrFail();
        $this->assertNull($absence->start_time);
        $this->assertNull($absence->end_time);
        $this->assertFalse($absence->isPartial());
    }

    public function test_editing_a_full_day_absence_to_add_times_makes_it_partial(): void
    {
        $worker = User::factory()->worker()->create();
        $absence = Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-10',
        ]);
        $this->assertFalse($absence->isPartial());

        $this->actingAs($this->admin)->put("/panel/absences/{$absence->id}", [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-10',
            'start_time' => '15:00',
            'end_time' => '18:00',
        ])->assertRedirect(route('panel.absences.index'))->assertSessionHasNoErrors();

        $this->assertTrue($absence->refresh()->isPartial());
        $this->assertSame(3.0, $absence->partialHours());
    }

    public function test_editing_a_partial_absence_to_clear_times_makes_it_full_day(): void
    {
        $worker = User::factory()->worker()->create();
        $absence = Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-10',
            'start_time' => '12:00',
            'end_time' => '14:00',
        ]);
        $this->assertTrue($absence->isPartial());

        $this->actingAs($this->admin)->put("/panel/absences/{$absence->id}", [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERMIT,
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-10',
            'start_time' => '',
            'end_time' => '',
        ])->assertRedirect(route('panel.absences.index'))->assertSessionHasNoErrors();

        $this->assertFalse($absence->refresh()->isPartial());
    }

    public function test_vacation_without_a_subtype_is_rejected(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-05',
        ])->assertSessionHasErrors('subtype');

        $this->assertSame(0, Absence::count());
    }

    public function test_subtype_must_match_the_type(): void
    {
        $worker = User::factory()->worker()->create();

        // Un subtipo de festivo (regional) no vale para unas vacaciones
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_REGIONAL,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-05',
        ])->assertSessionHasErrors('subtype');
    }

    public function test_leave_subtype_is_saved(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_SICK,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-05',
        ])->assertRedirect(route('panel.absences.index'));

        $this->assertDatabaseHas('absences', ['user_id' => $worker->id, 'type' => 'leave', 'subtype' => 'sick']);
    }

    public function test_leave_rejects_a_subtype_from_another_type(): void
    {
        $worker = User::factory()->worker()->create();

        // «Personal» es subtipo de vacaciones, no vale para una ausencia
        $this->actingAs($this->admin)->post('/panel/absences', [
            'user_id' => $worker->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-05',
            'end_date' => '2026-08-05',
        ])->assertSessionHasErrors('subtype');
    }

    public function test_calendar_pdf_downloads_for_a_worker(): void
    {
        $worker = User::factory()->worker()->create();
        Absence::create([
            'user_id' => $worker->id,
            'type' => Absence::TYPE_VACATION,
            'subtype' => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-08-01',
            'end_date' => '2026-08-10',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('panel.absences.calendar', ['worker_id' => $worker->id, 'year' => 2026]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }
}
