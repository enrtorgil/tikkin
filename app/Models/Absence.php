<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ausencia de un trabajador (o de toda la empresa si user_id es null → festivo).
 * Las justificadas reducen el objetivo de horas del período.
 */
class Absence extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'subtype',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'note',
        'created_by',
    ];

    // Tres tipos, cada uno con subtipos: vacaciones, festivos y «ausencia» (que
    // agrupa permiso, baja e injustificada).
    public const TYPE_VACATION = 'vacation';

    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_LEAVE = 'leave';

    public const TYPES = [
        self::TYPE_VACATION,
        self::TYPE_HOLIDAY,
        self::TYPE_LEAVE,
    ];

    // Subtipos de vacaciones/festivos (dan color al calendario)...
    public const SUBTYPE_PERSONAL = 'personal';   // vacaciones que elige el trabajador

    public const SUBTYPE_COMPANY = 'company';     // vacaciones que pone la empresa

    public const SUBTYPE_REGIONAL = 'regional';   // festivo regional/local

    public const SUBTYPE_NATIONAL = 'national';   // festivo nacional

    // ...y subtipos de «ausencia» (leave):
    public const SUBTYPE_PERMIT = 'permit';       // permiso justificado

    public const SUBTYPE_SICK = 'sick';           // baja

    /**
     * Compensación a cuenta de la bolsa: EXCUSA el objetivo como cualquier ausencia (el
     * día queda neutro) y además GASTA saldo por esas mismas horas. El gasto no se
     * guarda en ninguna parte: se deriva de esta ausencia con el mismo cálculo que la
     * excusa, así cada hora se cuenta UNA vez. Ver WorkerReport::$compensationHours.
     */
    public const SUBTYPE_COMPENSATION = 'compensation';

    public const SUBTYPE_UNJUSTIFIED = 'unjustified'; // no reduce el objetivo de horas (penaliza)

    /**
     * Subtipos que NO reducen el objetivo de horas: quedan como déficit del saldo.
     *
     * La compensación NO va aquí, aunque gaste saldo: sí reduce el objetivo (el día
     * queda neutro) y el gasto se deriva aparte. Si se añadiera, el día restaría DOS
     * veces: por el gasto y por el objetivo sin cubrir.
     * Ver App\Support\WorkerReport::$compensationHours.
     */
    public const NON_TARGET_REDUCING_SUBTYPES = [self::SUBTYPE_UNJUSTIFIED];

    /** Subtipos válidos para cada tipo. */
    public const SUBTYPES = [
        self::TYPE_VACATION => [self::SUBTYPE_PERSONAL, self::SUBTYPE_COMPANY],
        self::TYPE_HOLIDAY => [self::SUBTYPE_REGIONAL, self::SUBTYPE_NATIONAL],
        self::TYPE_LEAVE => [self::SUBTYPE_PERMIT, self::SUBTYPE_SICK, self::SUBTYPE_COMPENSATION, self::SUBTYPE_UNJUSTIFIED],
    ];

    /** Colores pastel del calendario por subtipo (como el PDF original del ERP). */
    public const CALENDAR_COLORS = [
        self::SUBTYPE_PERSONAL => '#bbdefb',
        self::SUBTYPE_COMPANY => '#ffe0b2',
        self::SUBTYPE_REGIONAL => '#c8e6c9',
        self::SUBTYPE_NATIONAL => '#ffcdd2',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** ¿Es una compensación a cuenta de la bolsa (excusa el objetivo y gasta saldo)? */
    public function isCompensation(): bool
    {
        return $this->subtype === self::SUBTYPE_COMPENSATION;
    }

    /** Ausencia legítima (todas salvo la injustificada). */
    public function isJustified(): bool
    {
        return $this->subtype !== self::SUBTYPE_UNJUSTIFIED;
    }

    public function isCompanyWide(): bool
    {
        return $this->user_id === null;
    }

    /** Ausencia parcial (por horas) en lugar de día completo. */
    public function isPartial(): bool
    {
        return $this->start_time !== null && $this->end_time !== null;
    }

    /**
     * Subtipos válidos para un tipo dado.
     *
     * @return list<string>
     */
    public static function subtypesFor(?string $type): array
    {
        return self::SUBTYPES[$type] ?? [];
    }

    /** Solo la «ausencia» (leave) admite horas; vacaciones y festivos son de día completo. */
    public static function allowsHours(?string $type): bool
    {
        return $type === self::TYPE_LEAVE;
    }

    /** Clave de color para el calendario (subtipo, con respaldo si es antiguo/nulo). */
    public function calendarKey(): string
    {
        if ($this->subtype !== null) {
            return $this->subtype;
        }

        return $this->type === self::TYPE_VACATION ? self::SUBTYPE_PERSONAL : self::SUBTYPE_NATIONAL;
    }

    /** Horas que cubre una ausencia parcial en cada día (0 si es de día completo). */
    public function partialHours(): float
    {
        if (! $this->isPartial()) {
            return 0.0;
        }

        return abs(Carbon::parse($this->start_time)->floatDiffInHours(Carbon::parse($this->end_time)));
    }

    /**
     * Ausencia del trabajador (propia o de empresa) que se solapa con el tramo
     * [from, to], o null.
     *
     * Es el reverso de overlapsTimeEntry(): impide registrar trabajo sobre un
     * no-trabajo ya registrado. Sin esto el saldo se infla con horas fantasma, porque
     * la ausencia reduce el objetivo Y el fichaje suma lo trabajado.
     */
    public static function coveringRange(int $userId, Carbon $from, Carbon $to): ?self
    {
        return static::query()
            ->where(fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->get()
            ->first(function (self $absence) use ($from, $to) {
                if (! $absence->isPartial()) {
                    return true; // día completo: basta el solape de fechas
                }

                // Parcial: se comparan instantes reales (soporta turnos nocturnos).
                $day = $absence->start_date->toDateString();
                $start = Carbon::parse($day.' '.substr((string) $absence->start_time, 0, 5));
                $end = Carbon::parse($day.' '.substr((string) $absence->end_time, 0, 5));

                return $from->lt($end) && $start->lt($to);
            });
    }

    /** Ausencia que cubre un instante dado (p. ej. el momento de fichar), o null. */
    public static function coveringMoment(int $userId, Carbon $moment): ?self
    {
        return self::coveringRange($userId, $moment, $moment->copy()->addMinute());
    }

    /**
     * Ausencias que REDUCEN el objetivo de horas (todas salvo la injustificada) y
     * afectan a un trabajador (propias o de empresa) solapando el rango [from, to].
     */
    public function scopeReducesTargetFor(Builder $query, int $userId, Carbon $from, Carbon $to): Builder
    {
        // El OR con null incluye datos antiguos sin subtipo (cuentan como reductores).
        return $query
            ->where(fn (Builder $q) => $q->whereNotIn('subtype', self::NON_TARGET_REDUCING_SUBTYPES)->orWhereNull('subtype'))
            ->where(fn (Builder $q) => $q->where('user_id', $userId)->orWhereNull('user_id'))
            ->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from);
    }

    /**
     * ¿Existe ya una ausencia DEL PROPIO trabajador que se solape en fechas y horas?
     * Si alguna es de día completo basta el solape de fechas; dos parciales (un día
     * cada una) solo chocan si coinciden el día y el tramo horario.
     *
     * Las ausencias de empresa (`user_id` null) se dejan fuera a propósito: unas
     * vacaciones de dos semanas tienen que poder incluir un festivo. No hay doble
     * conteo, porque WorkerReport excusa cada día UNA vez aunque lo cubran varias.
     */
    public static function hasOverlap(int $userId, string $startDate, string $endDate, ?string $startTime, ?string $endTime, ?int $exceptId = null): bool
    {
        $newPartial = $startTime !== null && $endTime !== null;

        $candidates = static::query()
            ->where('user_id', $userId)
            ->when($exceptId, fn (Builder $query) => $query->where('id', '!=', $exceptId))
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get();

        foreach ($candidates as $existing) {
            if (! $existing->isPartial() || ! $newPartial) {
                return true;
            }

            if ($existing->start_date->toDateString() === $startDate && self::timesOverlap(
                substr((string) $existing->start_time, 0, 5),
                substr((string) $existing->end_time, 0, 5),
                $startTime,
                $endTime,
            )) {
                return true;
            }
        }

        return false;
    }

    private static function timesOverlap(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
    {
        return $aStart < $bEnd && $bStart < $aEnd;
    }

    /**
     * ¿Hay algún fichaje del trabajador que se solape con esta ausencia? Una ausencia
     * (no-trabajo) no puede convivir con un fichaje (trabajo) en el mismo tramo.
     * Día completo: cualquier fichaje cuyo día caiga en el rango. Parcial: solape horario.
     */
    public static function overlapsTimeEntry(int $userId, string $startDate, string $endDate, ?string $startTime = null, ?string $endTime = null): bool
    {
        $rangeStart = Carbon::parse($startDate)->startOfDay();
        $rangeEnd = Carbon::parse($endDate)->endOfDay();

        // Se comparan instantes, no horas sueltas: así un turno nocturno (22:00 → 06:00
        // del día siguiente) también cuenta en el día en el que termina.
        $entries = TimeEntry::query()
            ->where('user_id', $userId)
            ->where('clock_in', '<=', $rangeEnd)
            ->get(['clock_in', 'clock_out'])
            // Un turno abierto llega hasta AHORA, no es infinito: si no, cualquier
            // ausencia futura chocaría con él y el fan-out omitiría a todo el que
            // estuviera fichando en ese momento.
            ->filter(fn (TimeEntry $entry) => ($entry->clock_out ?? now())->gte($rangeStart));

        // Día completo: basta con que exista cualquier fichaje que toque el rango.
        if ($startTime === null || $endTime === null) {
            return $entries->isNotEmpty();
        }

        // Parcial (un solo día): solape real del tramo con algún fichaje.
        $absenceStart = Carbon::parse($startDate.' '.substr($startTime, 0, 5));
        $absenceEnd = Carbon::parse($startDate.' '.substr($endTime, 0, 5));

        return $entries->contains(fn (TimeEntry $entry) => $entry->clock_in->lt($absenceEnd)
            && $absenceStart->lt($entry->clock_out ?? now()));
    }
}
