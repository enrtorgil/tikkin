<?php

namespace App\Models;

use App\Models\Concerns\StampsImpersonation;
use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory;

    use StampsImpersonation;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'clock_in',
        'clock_out',
        'end_reason',
        'closed_automatically',
        'edited_by',
        'notes',
        'latitude',
        'longitude',
        'clock_out_latitude',
        'clock_out_longitude',
    ];

    /** Fin de jornada declarado por el trabajador (o auto-cierre). */
    public const END_SHIFT = 'shift';

    /** Pausa: el trabajador reanudará más tarde. */
    public const END_BREAK = 'break';

    /**
     * Hueco máximo entre dos segmentos para que sigan siendo la MISMA jornada.
     * Por encima, el turno nuevo arranca una jornada distinta (soporta nocturnos).
     */
    public const SAME_SESSION_GAP_SECONDS = 6 * 3600;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'closed_automatically' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'clock_out_latitude' => 'decimal:7',
            'clock_out_longitude' => 'decimal:7',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(TimeEntryIncident::class);
    }

    /**
     * Turnos abiertos (sin hora de salida).
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('clock_out');
    }

    public function isOpen(): bool
    {
        return $this->clock_out === null;
    }

    /**
     * Fichajes del trabajador que se solapan con el intervalo [start, end]
     * (end null = turno abierto → hasta ahora). Permite excluir un id.
     */
    public function scopeOverlapping(Builder $query, int $userId, Carbon $start, ?Carbon $end, ?int $exceptId = null): Builder
    {
        $end ??= now();

        return $query->where('user_id', $userId)
            ->when($exceptId, fn (Builder $q) => $q->where('id', '!=', $exceptId))
            ->where('clock_in', '<', $end)
            ->where(fn (Builder $q) => $q->whereNull('clock_out')->orWhere('clock_out', '>', $start));
    }

    /** Segmento cerrado como pausa (el trabajador tenía intención de reanudar). */
    public function isBreak(): bool
    {
        return $this->end_reason === self::END_BREAK;
    }

    /**
     * Duración del turno en segundos; los turnos abiertos cuentan hasta ahora.
     */
    public function durationInSeconds(): int
    {
        return (int) $this->clock_in->diffInSeconds($this->clock_out ?? now());
    }

    /**
     * Contexto de la JORNADA a la que pertenece este fichaje: su inicio real (el
     * primer segmento) y los segundos ya trabajados en los segmentos anteriores.
     *
     * Retrocede mientras el segmento previo se cerrase como PAUSA explícita y el
     * hueco fuese corto. Un fin de jornada, un cierre automático o un hueco largo
     * cortan la cadena: ahí empieza una jornada nueva.
     *
     * @param  Collection<int, TimeEntry>|null  $preloaded  Fichajes del trabajador ya
     *                                                      cargados, para no consultar
     *                                                      uno a uno en listados.
     * @return array{0: Carbon, 1: int}
     */
    public function sessionContext(?Collection $preloaded = null): array
    {
        $sessionStart = $this->clock_in;
        $workedSeconds = 0;
        $since = $this->clock_in->copy()->subDays(2)->startOfDay();

        $previous = $preloaded !== null
            ? $preloaded
                ->filter(fn (TimeEntry $entry) => $entry->clock_out !== null
                    && $entry->id !== $this->id
                    && $entry->clock_in->gte($since))
                ->sortByDesc('clock_in')
                ->values()
            : static::query()
                ->where('user_id', $this->user_id)
                ->whereNotNull('clock_out')
                ->when($this->id, fn (Builder $query) => $query->where('id', '!=', $this->id))
                ->where('clock_in', '>=', $since)
                ->orderByDesc('clock_in')
                ->get();

        foreach ($previous as $entry) {
            $gap = $entry->clock_out->diffInSeconds($sessionStart, false);

            if ($gap < 0 || $gap >= self::SAME_SESSION_GAP_SECONDS || ! $entry->isBreak()) {
                break;
            }

            $workedSeconds += $entry->durationInSeconds();
            $sessionStart = $entry->clock_in;
        }

        return [$sessionStart, $workedSeconds];
    }
}
