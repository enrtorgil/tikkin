<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_login_screen_can_be_rendered(): void
    {
        $this->get('/worker-login')->assertOk()->assertSee('NIF');
    }

    public function test_worker_can_login_with_nif_and_pin(): void
    {
        $worker = User::factory()->worker()->create(['nif' => '12345678Z']);

        $response = $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234']);

        $this->assertAuthenticatedAs($worker);
        $response->assertRedirect(route('clock.show'));
    }

    public function test_nif_is_normalized_to_uppercase(): void
    {
        $worker = User::factory()->worker()->create(['nif' => '12345678Z']);

        $this->post('/worker-login', ['nif' => ' 12345678z ', 'pin' => '1234']);

        $this->assertAuthenticatedAs($worker);
    }

    public function test_login_fails_with_wrong_pin(): void
    {
        User::factory()->worker()->create(['nif' => '12345678Z']);

        $response = $this->from('/worker-login')->post('/worker-login', ['nif' => '12345678Z', 'pin' => '9999']);

        $this->assertGuest();
        $response->assertRedirect('/worker-login');
        $response->assertSessionHasErrors('nif');
    }

    public function test_inactive_worker_cannot_login(): void
    {
        User::factory()->worker()->inactive()->create(['nif' => '12345678Z']);

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234']);

        $this->assertGuest();
    }

    public function test_guest_visiting_clock_screen_is_redirected_to_unified_login(): void
    {
        $this->get('/clock')->assertRedirect(route('login'));
    }

    public function test_guest_visiting_panel_is_redirected_to_login_admin_tab(): void
    {
        $this->get('/panel')->assertRedirect(route('login', ['tab' => 'admin']));
    }

    public function test_unified_login_contains_both_forms(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(__('app.auth.worker_tab'))
            ->assertSee(__('app.auth.admin_tab'))
            ->assertSee('name="nif"', false)
            ->assertSee('name="email"', false);
    }

    /** Sin el lema, en pantallas anchas el nombre quedaba aislado en la cabecera. */
    public function test_the_login_shows_the_tagline_next_to_the_name(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('brand-tagline', false)
            ->assertSee(__('app.clock.tagline'));
    }

    public function test_the_active_login_tab_uses_the_palette_colour(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee("tab.classList.toggle('bg-brand-600', active)", false)
            ->assertDontSee("tab.classList.toggle('dark:bg-white', active)", false);
    }

    public function test_authenticated_worker_visiting_login_pages_goes_to_clock_screen(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/worker-login')->assertRedirect(route('clock.show'));
        $this->actingAs($worker)->get('/login')->assertRedirect(route('clock.show'));
    }

    public function test_worker_cannot_access_admin_panel(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/panel')->assertForbidden();
    }

    public function test_deactivated_worker_is_logged_out_on_next_request(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker);
        $worker->update(['active' => false]);

        $this->get('/clock')->assertRedirect(route('worker.login'));
        $this->assertGuest();
    }

    public function test_root_redirects_each_role_to_its_screen(): void
    {
        $this->get('/')->assertRedirect(route('worker.login'));

        $worker = User::factory()->worker()->create();
        $this->actingAs($worker)->get('/')->assertRedirect(route('clock.show'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/')->assertRedirect(route('panel.dashboard'));
    }
}
