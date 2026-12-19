<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            SettingsSeeder::class,
        ]);

        if (app()->environment('local') || config('app.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
