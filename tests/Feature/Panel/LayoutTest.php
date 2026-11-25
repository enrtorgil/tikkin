<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use App\Models\User;
use App\Support\BrandPalette;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_the_brand_is_the_app_name_and_the_company_goes_apart(): void
    {
        Setting::set('company_name', 'Empresa Demo S.L.');

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('panel.dashboard'))
            ->assertOk()
            ->assertDontSee(BrandPalette::markPath(), false)
            ->getContent();

        $this->assertSame(2, substr_count($html, 'Tikk<span class="brand-in'));
        $this->assertSame(1, substr_count($html, 'Empresa Demo S.L.'));
        $this->assertStringContainsString('dark:text-neutral-400">Empresa Demo S.L.</p>', $html);
    }
}
