<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar_path',
        'password',
        'nif',
        'pin',
        'role',
        'active',
        'contract_hours',
        'contract_period',
        'working_days',
        'working_days_per_week',
        'auto_close_time',
        'max_shift_duration',
        'balance_opening',
        'balance_since',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'pin',
        'remember_token',
    ];

    public const ROLE_USER = 'user';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPERADMIN = 'superadmin';

    public const CONTRACT_PERIODS = ['day', 'week', 'month'];

    /** Días de la semana, en orden, tal y como los devuelve Carbon::format('l'). */
    public const WEEKDAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /** Días laborables por defecto (L–V) si el trabajador no tiene patrón propio. */
    public const DEFAULT_WORKING_DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'pin' => 'hashed',
            'active' => 'boolean',
            'contract_hours' => 'decimal:2',
            'working_days' => 'array',
            'working_days_per_week' => 'integer',
            'nav_order' => 'array',
            'max_shift_duration' => 'integer',
            'balance_opening' => 'decimal:2',
            'balance_since' => 'date',
        ];
    }

    /**
     * URL pública del avatar, o null si no tiene imagen.
     */
    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPERADMIN], true);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /**
     * Turno abierto actual (si está fichado). El filtro va DENTRO de ofMany:
     * fuera, un fichaje cerrado más reciente taparía al abierto.
     */
    public function openTimeEntry(): HasOne
    {
        return $this->hasOne(TimeEntry::class)->ofMany(
            ['clock_in' => 'max'],
            fn ($query) => $query->whereNull('clock_out'),
        );
    }

    public function isClockedIn(): bool
    {
        return $this->openTimeEntry()->exists();
    }

    /**
     * Config efectiva: la del trabajador prevalece sobre la genérica de empresa.
     */
    public function effectiveAutoCloseTime(): ?string
    {
        return $this->auto_close_time ?? Setting::get('default_auto_close_time');
    }

    public function effectiveMaxShiftDuration(): ?int
    {
        $value = $this->max_shift_duration ?? Setting::get('default_max_shift_duration');

        return $value !== null ? (int) $value : null;
    }

    /**
     * Días fijos que trabaja, o null si su patrón es rotativo (días distintos cada
     * semana). Sin patrón propio se asume L–V.
     *
     * @return list<string>|null
     */
    public function effectiveWorkingDays(): ?array
    {
        if (is_array($this->working_days) && $this->working_days !== []) {
            return array_values(array_intersect(self::WEEKDAYS, $this->working_days));
        }

        // Un número de días sin conjunto = rotativo declarado explícitamente.
        return $this->working_days_per_week !== null ? null : Setting::defaultWorkingDays();
    }

    /**
     * Días que trabaja a la semana. Es el divisor del contrato: fija cuántas horas
     * vale UN día, y por tanto cuánto descuenta del objetivo un día de ausencia.
     */
    public function effectiveDaysPerWeek(): int
    {
        $days = $this->effectiveWorkingDays();

        if ($days !== null) {
            return max(1, count($days));
        }

        return min(7, max(1, (int) ($this->working_days_per_week ?? Setting::defaultDaysPerWeek())));
    }

    /** ¿Trabaja días distintos cada semana (no hay conjunto fijo de días)? */
    public function hasRotatingPattern(): bool
    {
        return $this->effectiveWorkingDays() === null;
    }

    /**
     * Estado del trabajador en el momento $now, según sus fichajes:
     *   open    — turno abierto ahora mismo.
     *   paused  — el último fichaje se cerró como pausa (reanudará).
     *   done    — jornada finalizada (último fichaje cerrado como fin de jornada).
     *   absent  — sin actividad de la jornada actual (sin fichar).
     *
     * La pausa/fin de jornada la declara el trabajador (end_reason), no se infiere.
     * Soporta turnos nocturnos: la jornada "actual" puede haber empezado ayer, por
     * eso se considera reciente un fichaje cerrado hace menos de 6 h.
     *
     * @param  Collection<int, TimeEntry>  $recentEntries  Fichajes del trabajador de ayer y hoy.
     */
    public function shiftStatus(Carbon $now, ?TimeEntry $openEntry, Collection $recentEntries): string
    {
        if ($openEntry) {
            return 'open';
        }

        // Fichaje cerrado más reciente y si pertenece a la jornada actual (hoy o
        // cerrado hace poco → turno nocturno que cruzó la medianoche).
        $last = $recentEntries->sortByDesc('clock_in')->first();
        $currentShift = $last && (
            $last->clock_in->isSameDay($now)
            || ($last->clock_out && $last->clock_out->diffInHours($now) < 6)
        );

        if ($currentShift) {
            return $last->isBreak() ? 'paused' : 'done';
        }

        return 'absent';
    }
}
