<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\BrandPalette;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const COMPANY_FIELDS = [
        'company_name',
        'company_cif',
        'company_address',
        'company_phone',
        'company_email',
    ];

    private const FEATURES = [
        'feature_control_turnos',
        'feature_cierre_automatico',
        'feature_duracion_maxima',
        'feature_geolocalizacion',
    ];

    public function edit(): View
    {
        $keys = array_merge(
            self::COMPANY_FIELDS,
            self::FEATURES,
            ['default_auto_close_time', 'default_max_shift_duration', BrandPalette::SETTING_KEY],
        );

        $settings = collect($keys)->mapWithKeys(fn ($key) => [$key => Setting::get($key)]);

        return view('panel.settings.edit', [
            'settings' => $settings,
            'palettes' => BrandPalette::PALETTES,
            'palette' => BrandPalette::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_cif' => ['nullable', 'string', 'max:20'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'default_auto_close_time' => ['nullable', 'date_format:H:i'],
            'default_max_shift_duration' => ['nullable', 'integer', 'min:15', 'max:2880'],

            // Patrón de trabajo genérico (lo hereda quien no tenga el suyo propio)
            'default_work_pattern' => ['nullable', Rule::in(['fixed', 'rotating'])],
            'default_working_days' => ['nullable', 'array'],
            'default_working_days.*' => [Rule::in(User::WEEKDAYS)],
            'default_working_days_per_week' => [
                'nullable', 'integer', 'min:1', 'max:7',
                'required_if:default_work_pattern,rotating',
            ],

            BrandPalette::SETTING_KEY => ['nullable', Rule::in(array_keys(BrandPalette::PALETTES))],
        ]);

        foreach (self::COMPANY_FIELDS as $field) {
            Setting::set($field, $validated[$field] ?? null);
        }

        Setting::set('default_auto_close_time', $validated['default_auto_close_time'] ?? null);
        Setting::set('default_max_shift_duration', $validated['default_max_shift_duration'] ?? null);

        $rotating = ($validated['default_work_pattern'] ?? 'fixed') === 'rotating';
        Setting::set('default_work_pattern', $rotating ? 'rotating' : 'fixed');
        Setting::set('default_working_days', $rotating ? null : implode(',', $validated['default_working_days'] ?? User::DEFAULT_WORKING_DAYS));
        Setting::set('default_working_days_per_week', $rotating ? (string) $validated['default_working_days_per_week'] : null);

        Setting::set(BrandPalette::SETTING_KEY, $validated[BrandPalette::SETTING_KEY] ?? BrandPalette::DEFAULT);

        foreach (self::FEATURES as $feature) {
            Setting::set($feature, $request->boolean($feature) ? '1' : '0');
        }

        return redirect()->route('panel.settings.edit')
            ->with('status', __('app.settings.saved'));
    }
}
