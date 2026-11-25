<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_spanish(): void
    {
        $this->get('/login')->assertSee('Administración');
    }

    public function test_locale_can_be_switched_to_english_and_persists(): void
    {
        $this->get('/language/en')->assertRedirect();

        $this->get('/login')
            ->assertSessionHas('locale', 'en')
            ->assertSee('Administration')
            ->assertSee('ID number');
    }

    public function test_locale_can_be_switched_back_to_spanish(): void
    {
        $this->get('/language/en');
        $this->get('/language/es');

        $this->get('/login')->assertSee('Administración');
    }

    public function test_locale_can_be_switched_to_french(): void
    {
        $this->get('/language/fr')->assertRedirect();

        $this->get('/login')
            ->assertSessionHas('locale', 'fr')
            ->assertSee('Administration')
            ->assertSee('Code PIN');
    }

    public function test_every_supported_locale_can_be_switched_to(): void
    {
        foreach (array_keys(SetLocale::LANGUAGES) as $locale) {
            $this->get("/language/{$locale}")->assertRedirect();
            $this->get('/login')->assertSessionHas('locale', $locale)->assertOk();
        }
    }

    public function test_unsupported_locale_returns_404(): void
    {
        $this->get('/language/nl')->assertNotFound();
    }

    public function test_the_selector_offers_only_the_visible_languages(): void
    {
        $response = $this->get('/login')->assertOk();

        foreach (SetLocale::LANGUAGES as $locale => $name) {
            $response->assertSee(route('locale.switch', $locale), false);
        }

        foreach (SetLocale::HIDDEN_LANGUAGES as $locale => $name) {
            $response->assertDontSee(route('locale.switch', $locale), false);
            $response->assertDontSee($name);
        }
    }

    /** Apagado no es borrado: las traducciones siguen, pero no se pueden elegir. */
    public function test_a_hidden_language_cannot_be_chosen(): void
    {
        foreach (array_keys(SetLocale::HIDDEN_LANGUAGES) as $locale) {
            $this->assertFileExists(lang_path("{$locale}/app.php"));
            $this->get("/language/{$locale}")->assertNotFound();
        }
    }

    /** Quien lo tenía elegido antes de apagarlo vuelve al idioma por defecto. */
    public function test_a_hidden_language_saved_in_the_session_falls_back_to_the_default(): void
    {
        $this->withSession(['locale' => 'ca'])
            ->get('/login')
            ->assertOk()
            ->assertSee('Administración');
    }
}
