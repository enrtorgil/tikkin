<?php

namespace App\Http\Requests;

use App\Models\Absence;

/**
 * Solo fija el trabajador y el tipo; las reglas (solape con otras ausencias y con
 * fichajes) son las del formulario general de ausencias.
 */
class CompensationRequest extends AbsenceRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'user_id' => $this->route('user')->id,
            'type' => Absence::TYPE_LEAVE,
            'subtype' => Absence::SUBTYPE_COMPENSATION,
        ]);

        parent::prepareForValidation();
    }
}
