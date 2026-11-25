<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    /** Barra lateral (escritorio) y cabecera (móvil): las dos llevan al inicio del panel. */
    public function test_both_logos_link_to_the_dashboard(): void
    {
        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel.dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertSame(2, substr_count(
            $html,
            '<a href="'.route('panel.dashboard').'" class="focus:outline-none">',
        ));
    }
}
