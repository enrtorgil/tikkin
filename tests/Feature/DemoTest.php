<?php

namespace Tests\Feature;

use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Demo;
use Database\Seeders\AdminSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingsSeeder::class);
    }

    public function test_the_demo_commands_refuse_to_run_outside_the_demo(): void
    {
        $this->artisan('demo:tick')->assertFailed();
        $this->artisan('demo:reset')->assertFailed();
    }

    public function test_the_tick_clocks_the_staff_once_following_the_plan(): void
    {
        config(['app.demo' => true]);
        $this->travelTo('2026-06-10 19:00:00');

        $staff = collect(Demo::staffNifs())->map(fn (string $nif) => User::factory()->worker()->create([
            'nif' => $nif,
            'contract_hours' => 40,
            'contract_period' => 'week',
        ]));

        $shifts = $staff->flatMap(fn (User $worker) => Demo::plan($worker, today()));
        $planned = $shifts->count();
        $this->assertGreaterThan(0, $planned);

        $this->artisan('demo:tick')->assertSuccessful();
        $this->assertSame($planned, TimeEntry::query()->count());
        $this->assertSame(
            $shifts->filter(fn (array $shift) => $shift['out']->isFuture())->count(),
            TimeEntry::query()->whereNull('clock_out')->count(),
        );

        TimeEntry::query()->first()->delete();
        $this->artisan('demo:tick')->assertSuccessful();
        $this->assertSame($planned - 1, TimeEntry::query()->count());
    }

    /** Fuera de local las contraseñas serían aleatorias, y los botones del login no entrarían. */
    public function test_the_demo_seeds_the_public_admin_credentials(): void
    {
        config(['app.demo' => true]);
        $this->seed(AdminSeeder::class);

        $this->assertTrue(Auth::validate(['email' => AdminSeeder::ADMIN_EMAIL, 'password' => AdminSeeder::ADMIN_PASSWORD]));
        $this->assertTrue(Auth::validate(['email' => AdminSeeder::SUPERADMIN_EMAIL, 'password' => AdminSeeder::SUPERADMIN_PASSWORD]));
    }

    public function test_the_demo_sign_in_accounts_cannot_be_changed(): void
    {
        config(['app.demo' => true]);

        $admin = User::factory()->admin()->create(['email' => 'admin@test.es']);
        $worker = User::factory()->worker()->create(['nif' => Demo::WORKER_NIF]);

        $this->actingAs($admin)->patch(route('panel.users.toggleActive', $worker))->assertSessionHasErrors('active');
        $this->assertTrue($worker->refresh()->active);

        $this->actingAs($admin)->put(route('panel.profile.update'), [
            'name' => $admin->name,
            'email' => 'otro@test.es',
        ])->assertSessionHasErrors('email');
        $this->assertSame('admin@test.es', $admin->refresh()->email);
    }

    public function test_the_login_offers_one_click_access_only_in_the_demo(): void
    {
        $this->get('/login')->assertDontSee(__('app.demo.access_title'));

        config(['app.demo' => true]);

        $this->get('/login')
            ->assertSee(__('app.demo.access_title'))
            ->assertSee(__('app.demo.banner'));
    }
}
