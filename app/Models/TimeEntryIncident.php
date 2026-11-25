<?php

namespace App\Models;

use App\Models\Concerns\StampsImpersonation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeEntryIncident extends Model
{
    use StampsImpersonation;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'time_entry_id',
        'user_id',
        'created_by',
        'action',
        'status',
        'resolved_by',
        'resolved_at',
        'reason',
        'old_clock_in',
        'old_clock_out',
        'new_clock_in',
        'new_clock_out',
    ];

    public const ACTION_EDIT = 'edit';

    public const ACTION_DELETE = 'delete';

    public const ACTION_CREATE = 'create';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_clock_in' => 'datetime',
            'old_clock_out' => 'datetime',
            'new_clock_in' => 'datetime',
            'new_clock_out' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Corrección de la hora de entrada de un turno que seguía en curso: no propone
     * salida porque todavía no existe.
     *
     * Se resuelve distinto que una corrección normal. Una incidencia guarda la foto
     * del fichaje (`old_*`) y al aprobarla se exige que siga igual; un turno abierto
     * cambia sí o sí en cuanto el trabajador ficha la salida, así que compararla
     * caducaría la solicitud siempre. Aquí solo se mira (y solo se toca) la entrada.
     */
    public function onlyAdjustsStart(): bool
    {
        return $this->action === self::ACTION_EDIT
            && $this->old_clock_out === null
            && $this->new_clock_out === null;
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class, 'time_entry_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
