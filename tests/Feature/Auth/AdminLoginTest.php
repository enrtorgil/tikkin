<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_admin_can_login_and_reach_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('panel.dashboard'));

        $this->get('/panel')->assertOk();
    }

    public function test_superadmin_can_reach_panel(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->get('/panel')->assertOk();
    }

    public function test_admin_is_not_sent_to_worker_screen_by_a_stale_intended_url(): void
    {
        // Regresión: un guest tocó /clock (queda como intended); el admin no debe
        // acabar en /clock al iniciar sesión, sino en el panel
        $admin = User::factory()->admin()->create();

        $this->get('/clock')->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('panel.dashboard'));
    }

    public function test_admin_intended_panel_url_is_preserved(): void
    {
        $admin = User::factory()->admin()->create();

        // Un enlace profundo del panel sí se respeta tras el login
        $this->get('/panel/users')->assertRedirect(route('login', ['tab' => 'admin']));

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('panel.users.index'));
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'incorrecta',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $admin = User::factory()->admin()->inactive()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_regular_user_cannot_access_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/panel')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/panel')->assertRedirect(route('login', ['tab' => 'admin']));
    }

    public function test_user_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/logout')->assertRedirect(route('login', ['tab' => 'admin']));
        $this->assertGuest();
    }
}
