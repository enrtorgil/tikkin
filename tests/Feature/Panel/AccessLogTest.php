<?php
namespace Tests\Feature\Panel;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_is_recorded(): void
    {
        $admin = User::factory()->create([
            'role'     => User::ROLE_ADMIN,
            'email'    => 'jefa@empresa.com',
            'password' => Hash::make('secreto123'),
        ]);

        $this->post('/login', ['email' => 'jefa@empresa.com', 'password' => 'secreto123']);

        $log = AccessLog::query()->sole();
        $this->assertSame(AccessLog::LOGIN, $log->event);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_logout_is_recorded(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post('/logout');

        $this->assertSame(AccessLog::LOGOUT, AccessLog::query()->sole()->event);
    }

    public function test_failed_admin_login_records_the_email_without_a_user(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'jefa@empresa.com', 'password' => Hash::make('secreto123')]);

        $this->post('/login', ['email' => 'jefa@empresa.com', 'password' => 'la-que-no-es']);

        $log = AccessLog::query()->sole();
        $this->assertSame(AccessLog::FAILED, $log->event);
        $this->assertSame('jefa@empresa.com', $log->identifier);
    }

    /** Este login no dispara el evento `Failed`: lo cubre el registro explícito. */
    public function test_failed_worker_login_names_the_worker_when_the_nif_exists(): void
    {
        $worker = User::factory()->create(['role' => User::ROLE_USER, 'nif' => '12345678Z', 'pin' => Hash::make('1234')]);

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '9999']);

        $log = AccessLog::query()->sole();
        $this->assertSame(AccessLog::FAILED, $log->event);
        $this->assertSame('12345678Z', $log->identifier);
        $this->assertSame($worker->id, $log->user_id);
    }

    /** Un NIF que no existe no tiene a quién atribuirse: queda solo lo tecleado. */
    public function test_failed_worker_login_with_an_unknown_nif_has_no_user(): void
    {
        $this->post('/worker-login', ['nif' => '00000000A', 'pin' => '9999']);

        $log = AccessLog::query()->sole();
        $this->assertSame('00000000A', $log->identifier);
        $this->assertNull($log->user_id);
    }

    /** Un trabajador desactivado tampoco entra, pero su intento sí queda a su nombre. */
    public function test_failed_login_of_a_deactivated_worker_is_attributed(): void
    {
        $worker = User::factory()->create([
            'role' => User::ROLE_USER, 'nif' => '12345678Z', 'pin' => Hash::make('1234'), 'active' => false,
        ]);

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234'])
            ->assertSessionHasErrors('nif');

        $this->assertGuest();
        $this->assertSame($worker->id, AccessLog::query()->sole()->user_id);
    }

    public function test_the_pin_is_never_stored(): void
    {
        User::factory()->create(['role' => User::ROLE_USER, 'nif' => '12345678Z', 'pin' => Hash::make('1234')]);

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '9999']);

        $this->assertStringNotContainsString('9999', AccessLog::query()->sole()->toJson());
    }

    /** Sin silenciar el `Login` que dispara Auth, esto anotaría que entró el trabajador. */
    public function test_impersonation_is_recorded_as_such_and_not_as_a_login(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $worker     = User::factory()->create(['role' => User::ROLE_USER, 'active' => true]);

        $this->actingAs($superadmin)->post("/panel/impersonate/{$worker->id}");

        $log = AccessLog::query()->sole();
        $this->assertSame(AccessLog::IMPERSONATE_START, $log->event);
        $this->assertSame($superadmin->id, $log->user_id);
        $this->assertSame($worker->id, $log->target_user_id);
    }

    public function test_ending_impersonation_is_recorded(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $worker     = User::factory()->create(['role' => User::ROLE_USER, 'active' => true]);

        $this->actingAs($superadmin)->post("/panel/impersonate/{$worker->id}");
        $this->delete('/impersonate');

        $stop = AccessLog::query()->where('event', AccessLog::IMPERSONATE_STOP)->sole();
        $this->assertSame($superadmin->id, $stop->user_id);
        $this->assertSame($worker->id, $stop->target_user_id);
        $this->assertSame(0, AccessLog::query()->where('event', AccessLog::LOGIN)->count());
    }

    public function test_only_the_superadmin_reaches_the_page(): void
    {
        $admin      = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);

        $this->actingAs($admin)->get('/panel/access-logs')->assertForbidden();
        $this->actingAs($admin)->get('/panel/access-logs/data')->assertForbidden();
        $this->actingAs($superadmin)->get('/panel/access-logs')->assertOk();
    }

    public function test_the_menu_entry_is_superadmin_only(): void
    {
        $admin      = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);

        $this->actingAs($admin)->get('/panel')->assertDontSee(route('panel.access-logs.index'));
        $this->actingAs($superadmin)->get('/panel')->assertSee(route('panel.access-logs.index'));
    }
}
