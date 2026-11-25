<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Valores iniciales: ficha de empresa vacía y feature toggles.
     * Solo crea las claves que no existan (no pisa configuración ya editada).
     */
    public function run(): void
    {
        $defaults = [
            // Ficha de empresa
            'company_name' => '',
            'company_cif' => '',
            'company_address' => '',
            'company_phone' => '',
            'company_email' => '',
            // Feature toggles ('1' activo / '0' inactivo)
            'feature_control_turnos' => '1',
            'feature_cierre_automatico' => '0',
            'feature_duracion_maxima' => '0',
            'feature_geolocalizacion' => '1',
            // Valores genéricos de empresa (la config por trabajador prevalece)
            'default_auto_close_time' => null,
            'default_max_shift_duration' => null,
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
