<?php

namespace App\Listeners;

use App\Models\AccessLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Laravel descubre solo los métodos `handle*` por el tipo del argumento:
 * registrarlos además a mano duplicaría cada fila.
 */
class RecordAccessLog
{
    public function handleLogin(Login $event): void
    {
        if (AccessLog::isMuted()) {
            return;
        }

        AccessLog::record(AccessLog::LOGIN, $event->user->getAuthIdentifier());
    }

    public function handleLogout(Logout $event): void
    {
        if (AccessLog::isMuted() || $event->user === null) {
            return;
        }

        AccessLog::record(AccessLog::LOGOUT, $event->user->getAuthIdentifier());
    }

    /** `$event->user` viene a null si el email ni siquiera existe. */
    public function handleFailed(Failed $event): void
    {
        if (AccessLog::isMuted()) {
            return;
        }

        AccessLog::record(
            AccessLog::FAILED,
            $event->user?->getAuthIdentifier(),
            $event->credentials['email'] ?? $event->credentials['nif'] ?? null,
        );
    }
}
