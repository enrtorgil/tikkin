<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Deja constancia del superadmin real cuando el registro nace mientras suplanta a
 * otro usuario. Se engancha al evento `creating` del modelo, no a los controladores:
 * así cubre también cualquier sitio nuevo que cree registros sin acordarse de esto.
 *
 * Solo al CREAR: el rastro de las ediciones posteriores lo lleva su propia incidencia,
 * y sobrescribirlo aquí borraría quién creó de verdad el registro.
 */
trait StampsImpersonation
{
    protected static function bootStampsImpersonation(): void
    {
        static::creating(function (self $model) {
            if ($model->impersonated_by === null && Impersonation::active()) {
                $model->impersonated_by = Impersonation::impersonator()?->id;
            }
        });
    }

    /** Superadmin que lo registró suplantando, o null si lo hizo el propio usuario. */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonated_by');
    }

    public function wasImpersonated(): bool
    {
        return $this->impersonated_by !== null;
    }
}
