<?php

namespace App\Console\Commands;

use App\Support\Demo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Vuelve a dejar la demo como recién instalada, con el historial hasta ayer y el día de hoy en marcha. */
class DemoReset extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Borra y vuelve a sembrar la base de la demo';

    public function handle(): int
    {
        if (! Demo::enabled()) {
            $this->error('Solo funciona con APP_DEMO=true: borra la base entera.');

            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        Cache::flush();
        Storage::disk('public')->deleteDirectory('avatars');
        $this->call('demo:tick');

        return self::SUCCESS;
    }
}
