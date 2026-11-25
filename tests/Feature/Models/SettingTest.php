<?php

namespace Tests\Feature\Models;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_returns_default_when_key_is_missing(): void
    {
        $this->assertNull(Setting::get('missing_key'));
        $this->assertSame('fallback', Setting::get('missing_key', 'fallback'));
    }

    public function test_set_and_get_roundtrip_invalidates_cache(): void
    {
        Setting::set('company_name', 'Empresa S.L.');
        $this->assertSame('Empresa S.L.', Setting::get('company_name'));

        Setting::set('company_name', 'Otra S.L.');
        $this->assertSame('Otra S.L.', Setting::get('company_name'));
    }

    public function test_enabled_reads_feature_toggles(): void
    {
        Setting::set('feature_geolocalizacion', '1');
        $this->assertTrue(Setting::enabled('feature_geolocalizacion'));

        Setting::set('feature_geolocalizacion', '0');
        $this->assertFalse(Setting::enabled('feature_geolocalizacion'));

        $this->assertFalse(Setting::enabled('feature_inexistente'));
    }

    public function test_worker_pin_is_stored_hashed(): void
    {
        $worker = User::factory()->worker()->create();

        $this->assertNotSame('1234', $worker->pin);
        $this->assertTrue(Hash::check('1234', $worker->pin));
    }

    public function test_worker_config_prevails_over_company_defaults(): void
    {
        Setting::set('default_auto_close_time', '22:00:00');
        Setting::set('default_max_shift_duration', '600');

        $withOwnConfig = User::factory()->worker()->create([
            'auto_close_time' => '20:30:00',
            'max_shift_duration' => 480,
        ]);
        $withoutConfig = User::factory()->worker()->create();

        $this->assertSame('20:30:00', $withOwnConfig->effectiveAutoCloseTime());
        $this->assertSame(480, $withOwnConfig->effectiveMaxShiftDuration());

        $this->assertSame('22:00:00', $withoutConfig->effectiveAutoCloseTime());
        $this->assertSame(600, $withoutConfig->effectiveMaxShiftDuration());
    }
}
