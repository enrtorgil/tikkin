<?php

namespace Tests\Feature\Auth;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Límite de intentos de los dos logins. Contra un PIN de 4 dígitos es la única
 * defensa que hay, así que conviene que un cambio no lo desactive en silencio.
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const MAX_ATTEMPTS = 5;

    protected function tearDown(): void
    {
        RateLimiter::clear('worker-login:12345678Z|127.0.0.1');
        RateLimiter::clear('admin@test.es|127.0.0.1');

        parent::tearDown();
    }

    public function test_worker_login_locks_after_five_wrong_pins(): void
    {
        User::factory()->worker()->create(['nif' => '12345678Z']);

        for ($i = 0; $i < self::MAX_ATTEMPTS; $i++) {
            $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '0000'])
                ->assertSessionHasErrors('nif');
        }

        // El sexto ya no llega a comprobar el PIN: responde con el bloqueo
        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234'])
            ->assertSessionHasErrors('nif');

        $this->assertGuest();
    }

    public function test_a_correct_pin_before_the_limit_still_gets_in(): void
    {
        $worker = User::factory()->worker()->create(['nif' => '12345678Z']);

        for ($i = 0; $i < self::MAX_ATTEMPTS - 1; $i++) {
            $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '0000']);
        }

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234']);

        $this->assertAuthenticatedAs($worker);
    }

    public function test_a_successful_login_clears_the_counter(): void
    {
        $worker = User::factory()->worker()->create(['nif' => '12345678Z']);

        for ($i = 0; $i < self::MAX_ATTEMPTS - 1; $i++) {
            $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '0000']);
        }

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234']);
        $this->post('/logout');

        // Sin limpiar el contador, estos cuatro fallos volverían a bloquear
        for ($i = 0; $i < self::MAX_ATTEMPTS - 1; $i++) {
            $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '0000']);
        }

        $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '1234']);
        $this->assertAuthenticatedAs($worker);
    }

    public function test_admin_login_locks_after_five_wrong_passwords(): void
    {
        User::factory()->admin()->create(['email' => 'admin@test.es']);

        for ($i = 0; $i < self::MAX_ATTEMPTS; $i++) {
            $this->post('/login', ['email' => 'admin@test.es', 'password' => 'mal'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => 'admin@test.es', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_every_blocked_attempt_is_recorded_as_failed(): void
    {
        User::factory()->worker()->create(['nif' => '12345678Z']);

        for ($i = 0; $i < self::MAX_ATTEMPTS; $i++) {
            $this->post('/worker-login', ['nif' => '12345678Z', 'pin' => '0000']);
        }

        // Los intentos que llegan a comprobarse dejan rastro; el bloqueado no añade
        // ruido al registro porque ni se evalúa.
        $this->assertSame(
            self::MAX_ATTEMPTS,
            AccessLog::where('event', AccessLog::FAILED)->count(),
        );
    }
}
