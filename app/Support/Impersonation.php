<?php

namespace App\Support;

use App\Models\AccessLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Suplantación de identidad: un superadmin puede ver la app como otro usuario para
 * dar soporte («¿qué está viendo este trabajador?»).
 *
 * El superadmin SÍ puede actuar: es el rol de soporte y a veces resolver el problema
 * es hacerlo por el usuario. Lo que no se pierde es el rastro: los registros que nacen
 * mientras dura llevan `impersonated_by` con el superadmin real, sellado desde el
 * propio modelo (App\Models\Concerns\StampsImpersonation), no desde los controladores.
 */
class Impersonation
{
    /** Id del superadmin real mientras dura la suplantación. */
    private const SESSION_KEY = 'impersonator_id';

    public static function active(): bool
    {
        return Session::has(self::SESSION_KEY);
    }

    /** Superadmin real que está detrás de la sesión actual, o null. */
    public static function impersonator(): ?User
    {
        $id = Session::get(self::SESSION_KEY);

        return $id === null ? null : User::find($id);
    }

    /**
     * ¿Puede $actor ver la app como $target? Solo un superadmin activo, y nunca a
     * sí mismo, a otro superadmin (no aporta nada) ni a un usuario desactivado
     * (el middleware `active` lo echaría al instante).
     */
    public static function allows(User $actor, User $target): bool
    {
        return $actor->isSuperadmin()
        && ! self::active()
        && ! $actor->is($target)
        && ! $target->isSuperadmin()
        && $target->active;
    }

    /**
     * Quién está actuando de verdad: el superadmin si hay suplantación, y si no el
     * usuario autenticado. Es lo que firma las incidencias, para que el registro de
     * trazabilidad nombre a la persona que pulsó el botón y no a la que suplantaba.
     */
    public static function actorId(): ?int
    {
        return self::impersonator()?->id ?? Auth::id();
    }

    public static function start(User $actor, User $target): void
    {
        // El id se guarda DESPUÉS del login: Auth::login migra la sesión.
        AccessLog::muted(fn () => Auth::login($target));
        Session::put(self::SESSION_KEY, $actor->id);

        AccessLog::record(AccessLog::IMPERSONATE_START, $actor->id, targetUserId: $target->id);
    }

    /** Devuelve la sesión al superadmin real. Idempotente. */
    public static function stop(): ?User
    {
        $impersonator = self::impersonator();
        $target = Auth::user();

        Session::forget(self::SESSION_KEY);

        if ($impersonator === null) {
            return null;
        }

        AccessLog::muted(fn () => Auth::login($impersonator));

        AccessLog::record(AccessLog::IMPERSONATE_STOP, $impersonator->id, targetUserId: $target?->id);

        return $impersonator;
    }
}
