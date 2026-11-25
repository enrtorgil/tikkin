<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los selects de trabajador marcan quién está de baja. La marca depende de
 * `$worker->active`, así que si la consulta no trae esa columna el atributo es
 * null y TODOS salen como inactivos: es un fallo silencioso, de ahí el test.
 */
class WorkerFilterTest extends TestCase
{
    use RefreshDatabase;

    private const VISTAS = ['/panel/entries', '/panel/map', '/panel/absences', '/panel/access-logs'];

    public function test_only_inactive_workers_carry_the_inactive_mark(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        User::factory()->create(['role' => User::ROLE_USER, 'name' => 'Ana Activa', 'active' => true]);
        User::factory()->create(['role' => User::ROLE_USER, 'name' => 'Berta Baja', 'active' => false]);

        $marca = ' — '.__('app.users.inactive');

        foreach (self::VISTAS as $vista) {
            $respuesta = $this->actingAs($superadmin)->get($vista);

            $respuesta->assertOk();
            $respuesta->assertSee('Berta Baja'.$marca, false);
            $respuesta->assertDontSee('Ana Activa'.$marca, false);
        }
    }
}
