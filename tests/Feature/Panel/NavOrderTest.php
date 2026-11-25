<?php
namespace Tests\Feature\Panel;

use App\Models\User;
use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El orden del menú es preferencia personal de cada admin. Nunca decide QUÉ se ve
 * —eso lo manda el rol— ni permite sacar un item de su sección.
 */
class NavOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_reorder_a_section(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/panel/nav-order', ['order' => ['management' => ['reports', 'map']]])
            ->assertOk();

        $admin->refresh();

        $this->assertSame(['reports', 'map'], array_slice($admin->nav_order['management'], 0, 2));
        $this->assertEqualsCanonicalizing(
            Navigation::SECTIONS['management'],
            $admin->nav_order['management'],
        );
    }

    public function test_the_saved_order_is_what_the_sidebar_renders(): void
    {
        $admin = User::factory()->admin()->create([
            'nav_order' => ['management' => ['reports', 'incidents', 'absences', 'map', 'entries', 'users']],
        ]);

        $sections = collect(Navigation::forUser($admin))->keyBy('key');

        $this->assertSame(
            ['reports', 'incidents', 'absences', 'map', 'entries', 'users'],
            array_column($sections['management']['items'], 'key'),
        );
    }

    /** Sin esto, un admin podría colarse en su menú el item reservado al superadmin. */
    public function test_an_admin_cannot_smuggle_a_superadmin_item(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/panel/nav-order', ['order' => ['settings' => ['access_logs', 'settings']]])
            ->assertOk();

        $admin->refresh();

        $this->assertSame(['settings'], $admin->nav_order['settings']);
    }

    public function test_a_superadmin_keeps_its_own_item(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);

        $this->actingAs($superadmin)
            ->putJson('/panel/nav-order', ['order' => ['settings' => ['access_logs', 'settings']]])
            ->assertOk();

        $this->assertSame(['access_logs', 'settings'], $superadmin->refresh()->nav_order['settings']);
    }

    /** Un item inventado o de otra sección se descarta, no rompe el menú. */
    public function test_unknown_and_foreign_keys_are_dropped(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson('/panel/nav-order', ['order' => ['management' => ['no-existe', 'settings', 'map', 'map']]])
            ->assertOk();

        $order = $admin->refresh()->nav_order['management'];

        $this->assertSame('map', $order[0]);
        $this->assertEqualsCanonicalizing(Navigation::SECTIONS['management'], $order);
    }

    public function test_a_new_section_item_appears_without_touching_the_saved_order(): void
    {
        // Orden guardado de cuando 'reports' aún no existía en el menú
        $admin = User::factory()->admin()->create([
            'nav_order' => ['management' => ['map', 'users']],
        ]);

        $keys = array_column(
            collect(Navigation::forUser($admin))->keyBy('key')['management']['items'],
            'key',
        );

        $this->assertSame(['map', 'users'], array_slice($keys, 0, 2));
        $this->assertContains('reports', $keys);
    }

    public function test_resetting_restores_the_default_order(): void
    {
        $admin = User::factory()->admin()->create(['nav_order' => ['management' => ['reports']]]);

        $this->actingAs($admin)
            ->deleteJson('/panel/nav-order')
            ->assertOk();

        $this->assertNull($admin->refresh()->nav_order);

        // El aviso va en sesión porque el JS recarga justo después
        $this->assertSame(__('app.nav.reorder_restored'), session('status'));
    }

    public function test_a_worker_cannot_reach_the_endpoint(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->putJson('/panel/nav-order', ['order' => ['management' => ['map']]])
            ->assertForbidden();
    }

    /** El menú visible durante una suplantación es del suplantado, no del superadmin. */
    public function test_reordering_is_blocked_while_impersonating(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $admin      = User::factory()->admin()->create();

        $this->actingAs($superadmin)->post("/panel/impersonate/{$admin->id}");

        $this->putJson('/panel/nav-order', ['order' => ['management' => ['reports']]])
            ->assertForbidden();

        $this->assertNull($admin->refresh()->nav_order);
    }
}
