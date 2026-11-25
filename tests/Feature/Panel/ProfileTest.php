<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_see_their_profile(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel/profile')
            ->assertOk()
            ->assertSee($this->admin->email);
    }

    public function test_admin_can_update_name_and_email(): void
    {
        $this->actingAs($this->admin)->put('/panel/profile', [
            'name' => 'Nombre Nuevo',
            'email' => 'nuevo@empresa.test',
        ])->assertRedirect(route('panel.profile.edit'));

        $this->admin->refresh();
        $this->assertSame('Nombre Nuevo', $this->admin->name);
        $this->assertSame('nuevo@empresa.test', $this->admin->email);
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->actingAs($this->admin)->put('/panel/profile', [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'password' => 'nueva-password-123',
            'password_confirmation' => 'nueva-password-123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->admin)->put('/panel/profile', [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'password' => 'nueva-password-123',
            'password_confirmation' => 'nueva-password-123',
            'current_password' => 'incorrecta',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_password_changes_with_correct_current_password(): void
    {
        $this->actingAs($this->admin)->put('/panel/profile', [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'password' => 'nueva-password-123',
            'password_confirmation' => 'nueva-password-123',
            'current_password' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-password-123', $this->admin->fresh()->password));
    }

    public function test_workers_cannot_access_profile(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/panel/profile')->assertForbidden();
    }
}
