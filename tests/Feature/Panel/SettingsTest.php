<?php
namespace Tests\Feature\Panel;

use App\Models\Setting;
use App\Models\User;
use App\Support\BrandPalette;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->seed(SettingsSeeder::class);
    }

    public function test_settings_screen_shows_current_values(): void
    {
        Setting::set('company_name', 'Empresa Demo S.L.');

        $this->actingAs($this->admin)
            ->get('/panel/settings')
            ->assertOk()
            ->assertSee('Empresa Demo S.L.')
            ->assertSee('Control de turnos');
    }

    public function test_admin_can_update_company_and_toggles(): void
    {
        $response = $this->actingAs($this->admin)->put('/panel/settings', [
            'company_name'               => 'Empresa Demo S.L.',
            'company_cif'                => 'B12345678',
            'company_email'              => 'info@example.com',
            'feature_control_turnos'     => '1',
            'feature_geolocalizacion'    => '1',
            // cierre automático y duración máxima sin marcar → '0'
            'default_auto_close_time'    => '22:00',
            'default_max_shift_duration' => '600',
        ]);

        $response->assertRedirect(route('panel.settings.edit'));

        $this->assertSame('Empresa Demo S.L.', Setting::get('company_name'));
        $this->assertSame('B12345678', Setting::get('company_cif'));
        $this->assertTrue(Setting::enabled('feature_control_turnos'));
        $this->assertTrue(Setting::enabled('feature_geolocalizacion'));
        $this->assertFalse(Setting::enabled('feature_cierre_automatico'));
        $this->assertFalse(Setting::enabled('feature_duracion_maxima'));
        $this->assertSame('22:00', Setting::get('default_auto_close_time'));
        $this->assertSame('600', Setting::get('default_max_shift_duration'));
    }

    public function test_the_brand_palette_repaints_the_whole_app_including_the_login(): void
    {
        $this->actingAs($this->admin)->put('/panel/settings', [
            'brand_palette' => 'blue',
        ])->assertRedirect(route('panel.settings.edit'));

        $this->assertSame('blue', Setting::get('brand_palette'));

        $blue = BrandPalette::PALETTES['blue']['600'];

        $this->actingAs($this->admin)->get('/panel/settings')
            ->assertSee('--color-brand-600:' . $blue, false);

        $this->actingAs(User::factory()->worker()->create())->get('/clock')
            ->assertSee('--color-brand-600:' . $blue, false);

        auth()->logout();

        $this->get('/login')
            ->assertOk()
            ->assertSee('--color-brand-600:' . $blue, false)
            ->assertDontSee('--color-brand-600:' . BrandPalette::PALETTES['orange']['600'], false);
    }

    public function test_an_unknown_palette_is_rejected_and_the_app_falls_back(): void
    {
        $this->actingAs($this->admin)->put('/panel/settings', [
            'brand_palette' => 'fucsia-fosforito',
        ])->assertSessionHasErrors('brand_palette');

        Setting::set('brand_palette', 'ya-no-existe');
        auth()->logout();

        $this->assertSame('orange', BrandPalette::current());
        $this->get('/login')->assertSee('--color-brand-600:' . BrandPalette::PALETTES['orange']['600'], false);
    }

    /** Sin esto, una paleta nueva mal elegida deja la app ilegible y nada falla. */
    public function test_every_palette_is_complete_named_and_readable(): void
    {
        // PHP convierte las claves numéricas a int, así que se comparan como tal.
        $shades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

        $orange   = BrandPalette::PALETTES['orange'];
        $minOn600 = $this->contrast('#ffffff', $orange['600']);
        $minOn500 = $this->contrast('#ffffff', $orange['500']);

        foreach (BrandPalette::PALETTES as $key => $palette) {
            $this->assertSame($shades, array_keys($palette), "la paleta {$key} no tiene los 11 tonos");

            foreach ($palette as $shade => $hex) {
                $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $hex, "{$key}.{$shade} no es un hex");
            }

            foreach (['es', 'en'] as $locale) {
                $this->assertNotSame(
                    "app.settings.palettes.{$key}",
                    trans("app.settings.palettes.{$key}", [], $locale),
                    "la paleta {$key} no tiene nombre en {$locale}",
                );
            }

            $this->assertGreaterThanOrEqual($minOn600, $this->contrast('#ffffff', $palette['600']),
                "{$key}: el botón primario contrasta menos que el naranja");
            $this->assertGreaterThanOrEqual($minOn500, $this->contrast('#ffffff', $palette['500']),
                "{$key}: el hover del botón contrasta menos que el naranja");
            $this->assertGreaterThanOrEqual(4.5, $this->contrast($palette['400'], '#1e1e1e'),
                "{$key}: el texto en modo oscuro no llega a AA");
        }
    }

    /** El informe se firma en papel: apagar el tono no puede llegar a comerse el texto. */
    public function test_the_report_header_stays_readable_in_every_palette(): void
    {
        foreach (BrandPalette::PALETTES as $key => $palette) {
            $header = BrandPalette::desaturate($palette['700'], BrandPalette::PRINT_HEADER_SATURATION);

            $this->assertGreaterThanOrEqual(4.5, $this->contrast('#ffffff', $header),
                "{$key}: la cabecera del PDF no llega a AA");
        }
    }

    /** Contraste WCAG entre dos colores (1 = idénticos, 21 = negro sobre blanco). */
    private function contrast(string $a, string $b): float
    {
        $luminance = function (string $hex): float {
            $channels = [];

            foreach ([0, 2, 4] as $offset) {
                $value      = hexdec(substr(ltrim($hex, '#'), $offset, 2)) / 255;
                $channels[] = $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };

        $light = max($luminance($a), $luminance($b));
        $dark  = min($luminance($a), $luminance($b));

        return ($light + 0.05) / ($dark + 0.05);
    }

    public function test_the_favicon_follows_the_palette(): void
    {
        Setting::set('brand_palette', 'green');

        $green = BrandPalette::PALETTES['green']['400'];

        $this->get('/login')
            ->assertOk()
            ->assertSee('data:image/svg+xml,' . rawurlencode('<svg'), false)
            ->assertSee(rawurlencode('stop-color="' . $green . '"'), false);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs($this->admin)->put('/panel/settings', [
            'company_email'              => 'no-es-un-email',
            'default_auto_close_time'    => '25:99',
            'default_max_shift_duration' => '5',
        ])->assertSessionHasErrors(['company_email', 'default_auto_close_time', 'default_max_shift_duration']);
    }

    public function test_worker_cannot_access_settings(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/panel/settings')->assertForbidden();
        $this->actingAs($worker)->put('/panel/settings', [])->assertForbidden();
    }
}
