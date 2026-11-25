<?php
namespace Tests\Feature\Panel;

use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_see_users_index_and_data(): void
    {
        $worker = User::factory()->worker()->create(['name' => 'Worker Example']);

        $this->actingAs($this->admin)->get('/panel/users')->assertOk()->assertSee('Usuarios');

        $this->actingAs($this->admin)
            ->getJson('/panel/users/data?draw=1&start=0&length=25')
            ->assertOk()
            ->assertSee('Worker Example');
    }

    public function test_the_worker_name_links_to_their_profile_across_the_tables(): void
    {
        $worker = User::factory()->worker()->create(['name' => 'Worker Example']);
        $link   = route('panel.users.edit', $worker);

        TimeEntry::factory()->for($worker)->create([
            'clock_in'  => '2026-06-01 09:00:00',
            'clock_out' => '2026-06-01 17:00:00',
        ]);

        Absence::create([
            'user_id'    => $worker->id, 'type'      => Absence::TYPE_VACATION,
            'subtype'    => Absence::SUBTYPE_PERSONAL,
            'start_date' => '2026-06-10', 'end_date' => '2026-06-12',
            'created_by' => $this->admin->id,
        ]);

        foreach (['/panel/users/data', '/panel/entries/data', '/panel/absences/data'] as $endpoint) {
            $rows = $this->actingAs($this->admin)
                ->getJson($endpoint . '?draw=1&start=0&length=25')
                ->assertOk()
                ->json('data');

            $this->assertStringContainsString($link, $this->cells($rows), "sin enlace en {$endpoint}");
        }
    }

    public function test_a_plain_admin_gets_no_link_on_a_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create(['name' => 'Jefe Supremo']);
        $link       = route('panel.users.edit', $superadmin);

        // El enlace acabaría en 403, así que para un admin normal es texto plano.
        $asAdmin = $this->actingAs($this->admin)
            ->getJson('/panel/users/data?draw=1&start=0&length=25')->assertOk()->json('data');

        $this->assertStringContainsString('Jefe Supremo', $this->cells($asAdmin));
        $this->assertStringNotContainsString($link, $this->cells($asAdmin));

        $asSuperadmin = $this->actingAs(User::factory()->superadmin()->create())
            ->getJson('/panel/users/data?draw=1&start=0&length=25')->assertOk()->json('data');

        $this->assertStringContainsString($link, $this->cells($asSuperadmin));
    }

    /**
     * El HTML de todas las celdas en una sola cadena. Hay que pasar por el JSON
     * decodificado: en la respuesta cruda las barras van escapadas (`http:\/\/`) y
     * cualquier assertSee con una URL pasaría o fallaría por el motivo equivocado.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function cells(array $rows): string
    {
        return collect($rows)->map(fn(array $row) => implode(' ', array_filter($row, 'is_string')))->implode(' ');
    }

    public function test_worker_cannot_access_user_management(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/panel/users')->assertForbidden();
        $this->actingAs($worker)->get('/panel/users/data')->assertForbidden();
    }

    public function test_admin_can_create_a_worker_with_hashed_pin_and_normalized_nif(): void
    {
        $response = $this->actingAs($this->admin)->post('/panel/users', [
            'name'            => 'Nuevo Trabajador',
            'role'            => 'user',
            'active'          => '1',
            'nif'             => ' 87654321x ',
            'pin'             => '4321',
            'contract_hours'  => '40',
            'contract_period' => 'week',
        ]);

        $response->assertRedirect(route('panel.users.index'));

        $worker = User::query()->where('nif', '87654321X')->first();
        $this->assertNotNull($worker);
        $this->assertTrue(Hash::check('4321', $worker->pin));
        $this->assertSame('40.00', (string) $worker->contract_hours);
    }

    public function test_create_form_renders_contract_section(): void
    {
        $this->actingAs($this->admin)
            ->get(route('panel.users.create'))
            ->assertOk()
            ->assertSee(__('app.users.contract_and_shifts'));
    }

    public function test_creating_a_worker_requires_nif_and_pin(): void
    {
        $response = $this->actingAs($this->admin)->post('/panel/users', [
            'name' => 'Sin Credenciales',
            'role' => 'user',
        ]);

        $response->assertSessionHasErrors(['nif', 'pin']);
    }

    public function test_creating_an_admin_requires_email_and_password(): void
    {
        $response = $this->actingAs($this->admin)->post('/panel/users', [
            'name' => 'Admin Sin Credenciales',
            'role' => 'admin',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
    }

    public function test_admin_cannot_create_a_superadmin(): void
    {
        $response = $this->actingAs($this->admin)->post('/panel/users', [
            'name'     => 'Intruso',
            'role'     => 'superadmin',
            'email'    => 'intruso@test.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('role');
    }

    public function test_superadmin_can_create_a_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($superadmin)->post('/panel/users', [
            'name'     => 'Otro Superadmin',
            'role'     => 'superadmin',
            'email'    => 'soporte2@test.com',
            'password' => 'password123',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'soporte2@test.com', 'role' => 'superadmin']);
    }

    public function test_admin_cannot_edit_a_superadmin(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($this->admin)->get("/panel/users/{$superadmin->id}/edit")->assertForbidden();
        $this->actingAs($this->admin)->patch("/panel/users/{$superadmin->id}/active")->assertForbidden();
    }

    public function test_update_keeps_pin_and_password_when_blank(): void
    {
        $worker      = User::factory()->worker()->create();
        $originalPin = $worker->pin;

        $this->actingAs($this->admin)->put("/panel/users/{$worker->id}", [
            'name'   => 'Nombre Cambiado',
            'role'   => 'user',
            'active' => '1',
            'nif'    => $worker->nif,
            'pin'    => '',
        ])->assertRedirect(route('panel.users.index'));

        $worker->refresh();
        $this->assertSame('Nombre Cambiado', $worker->name);
        $this->assertSame($originalPin, $worker->pin);
    }

    public function test_update_changes_pin_when_provided(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->put("/panel/users/{$worker->id}", [
            'name'   => $worker->name,
            'role'   => 'user',
            'active' => '1',
            'nif'    => $worker->nif,
            'pin'    => '9876',
        ]);

        $this->assertTrue(Hash::check('9876', $worker->fresh()->pin));
    }

    public function test_creating_an_admin_discards_worker_fields(): void
    {
        $this->actingAs($this->admin)->post('/panel/users', [
            'name'               => 'Admin Con Basura',
            'role'               => 'admin',
            'email'              => 'admin2@test.com',
            'password'           => 'password123',
            // Campos de trabajador que no le corresponden:
            'nif'                => '11223344Z',
            'pin'                => '1234',
            'contract_hours'     => '40',
            'contract_period'    => 'week',
            'auto_close_time'    => '18:00',
            'max_shift_duration' => '600',
        ])->assertRedirect(route('panel.users.index'));

        $admin = User::query()->where('email', 'admin2@test.com')->first();
        $this->assertNotNull($admin);
        $this->assertNull($admin->nif);
        $this->assertNull($admin->pin);
        $this->assertNull($admin->contract_hours);
        $this->assertNull($admin->contract_period);
        $this->assertNull($admin->auto_close_time);
        $this->assertNull($admin->max_shift_duration);
    }

    public function test_creating_a_worker_discards_admin_credentials(): void
    {
        $this->actingAs($this->admin)->post('/panel/users', [
            'name'     => 'Trabajador Con Email',
            'role'     => 'user',
            'nif'      => '55667788K',
            'pin'      => '4321',
            // Campos de admin que no le corresponden:
            'email'    => 'worker@test.com',
            'password' => 'password123',
        ])->assertRedirect(route('panel.users.index'));

        $worker = User::query()->where('nif', '55667788K')->first();
        $this->assertNotNull($worker);
        $this->assertNull($worker->email);
        $this->assertNull($worker->password);
    }

    public function test_promoting_a_worker_to_admin_clears_worker_fields(): void
    {
        $worker = User::factory()->worker()->create([
            'contract_hours'  => 40,
            'contract_period' => 'week',
        ]);

        $this->actingAs($this->admin)->put("/panel/users/{$worker->id}", [
            'name'     => $worker->name,
            'role'     => 'admin',
            'active'   => '1',
            'email'    => 'promoted@test.com',
            'password' => 'password123',
        ])->assertRedirect(route('panel.users.index'));

        $worker->refresh();
        $this->assertSame('admin', $worker->role);
        $this->assertNull($worker->nif);
        $this->assertNull($worker->pin);
        $this->assertNull($worker->contract_hours);
        $this->assertNull($worker->contract_period);
    }

    public function test_toggle_active_deactivates_a_worker(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($this->admin)->patch("/panel/users/{$worker->id}/active");

        $this->assertFalse($worker->fresh()->active);
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $this->actingAs($this->admin)->patch("/panel/users/{$this->admin->id}/active");

        $this->assertTrue($this->admin->fresh()->active);
    }
}
