<?php

namespace App\Models;

use App\Support\Demo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de accesos. Solo se escribe: no hay edición ni borrado desde la app.
 */
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    public const LOGIN = 'login';

    public const LOGOUT = 'logout';

    public const FAILED = 'failed';

    public const IMPERSONATE_START = 'impersonate_start';

    public const IMPERSONATE_STOP = 'impersonate_stop';

    public const EVENTS = [
        self::LOGIN,
        self::LOGOUT,
        self::FAILED,
        self::IMPERSONATE_START,
        self::IMPERSONATE_STOP,
    ];

    protected static bool $muted = false;

    protected $fillable = [
        'user_id',
        'identifier',
        'event',
        'target_user_id',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * Suplantar llama a `Auth::login()`, que dispara `Login`: sin silenciarlo el
     * registro diría que entró el trabajador y quien entró fue el superadmin en su
     * nombre. La suplantación anota su propio evento.
     */
    public static function muted(callable $callback): mixed
    {
        static::$muted = true;

        try {
            return $callback();
        } finally {
            static::$muted = false;
        }
    }

    public static function isMuted(): bool
    {
        return static::$muted;
    }

    public static function record(string $event, ?int $userId = null, ?string $identifier = null, ?int $targetUserId = null): void
    {
        static::create([
            'user_id' => $userId,
            'identifier' => $identifier,
            'event' => $event,
            'target_user_id' => $targetUserId,
            'ip' => Demo::enabled() ? null : request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    public static function recordFailure(string $identifier, ?int $userId = null): void
    {
        static::record(self::FAILED, $userId, $identifier);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
