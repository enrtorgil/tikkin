<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Patrón de trabajo del formulario de usuario, compartido por alta y edición.
 *
 * El selector `work_pattern` no se guarda: solo decide cuál de los dos campos
 * persiste, para que nunca queden un conjunto de días y un número de días a la vez.
 */
trait HandlesWorkPattern
{
    /**
     * @return array<string, mixed>
     */
    protected function workPatternRules(): array
    {
        return [
            'work_pattern' => ['nullable', Rule::in(['fixed', 'rotating'])],
            'working_days' => ['nullable', 'array'],
            'working_days.*' => [Rule::in(User::WEEKDAYS)],
            'working_days_per_week' => [
                'nullable', 'integer', 'min:1', 'max:7',
                'required_if:work_pattern,rotating',
            ],
        ];
    }

    protected function normalizeWorkPattern(): void
    {
        $this->merge(match ($this->input('work_pattern')) {
            'rotating' => ['working_days' => null],
            'fixed' => ['working_days_per_week' => null],
            default => ['working_days' => null, 'working_days_per_week' => null],
        });
    }
}
