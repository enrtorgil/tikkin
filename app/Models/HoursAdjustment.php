<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ajuste/liquidación de la bolsa de horas de un trabajador: suma o resta horas al
 * saldo con un motivo. Solo recoge lo que un admin registra a mano.
 *
 * Las compensaciones (con días u horas libres) NO están aquí: son ausencias de
 * subtipo «compensación» y su gasto se deriva de ellas, no se guarda.
 * Ver App\Support\HoursBalance::compensationHours().
 */
class HoursAdjustment extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'hours',
        'kind',
        'reason',
        'created_by',
    ];

    /** Compensación pagada económicamente: resta del saldo pero SÍ computa en el tope de 80 h/año. */
    public const KIND_PAID = 'paid';

    /** Corrección manual del saldo (suma o resta). */
    public const KIND_MANUAL = 'manual';

    public const KINDS = [self::KIND_PAID, self::KIND_MANUAL];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hours' => 'decimal:2',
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
}
