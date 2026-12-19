<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /** Credenciales de desarrollo y de la demo pública. En cualquier otro entorno vienen del `.env`. */
    public const SUPERADMIN_EMAIL = 'superadmin@test.es';

    public const SUPERADMIN_PASSWORD = 'superadmin1234';

    public const ADMIN_EMAIL = 'admin@test.es';

    public const ADMIN_PASSWORD = 'admin1234';

    public function run(): void
    {
        $local = app()->environment('local') || Demo::enabled();

        $this->ensure(
            'Superadmin',
            User::ROLE_SUPERADMIN,
            env('SEED_SUPERADMIN_EMAIL') ?: self::SUPERADMIN_EMAIL,
            env('SEED_SUPERADMIN_PASSWORD') ?: ($local ? self::SUPERADMIN_PASSWORD : null),
        );

        $this->ensure(
            'Administrador',
            User::ROLE_ADMIN,
            env('SEED_ADMIN_EMAIL') ?: self::ADMIN_EMAIL,
            env('SEED_ADMIN_PASSWORD') ?: ($local ? self::ADMIN_PASSWORD : null),
        );
    }

    /**
     * Si la cuenta ya existe se deja intacta: con `updateOrCreate` cada `db:seed`
     * posterior al despliegue devolvía la contraseña inicial, tirando abajo la que
     * hubiera puesto el cliente.
     */
    private function ensure(string $name, string $role, string $email, ?string $password): void
    {
        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Cuenta {$email}: ya existe, no se toca.");

            return;
        }

        $generated = $password === null;
        $password ??= Str::password(16);

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'active' => true,
        ]);

        $this->command?->info($generated
            ? "Cuenta {$email} creada con contraseña generada: {$password}"
            : "Cuenta {$email} creada.");
    }
}
