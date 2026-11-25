<?php

namespace App\Http\Requests;

use App\Models\Absence;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AbsenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        // Cadenas vacías del formulario → null ("Toda la empresa" / "Todo el día")
        $merge = [];

        foreach (['user_id', 'subtype', 'start_time', 'end_time'] as $field) {
            if ($this->input($field) === '') {
                $merge[$field] = null;
            }
        }

        // "Hasta" vacío = mismo día que "Desde" (ausencia de un solo día)
        if (blank($this->input('end_date')) && filled($this->input('start_date'))) {
            $merge['end_date'] = $this->input('start_date');
        }

        // Las horas solo valen para una «ausencia» (leave) de un único día; en
        // vacaciones, festivos o rangos de varios días se descartan (día completo).
        $startDate = $this->input('start_date');
        $endDate = $merge['end_date'] ?? $this->input('end_date');
        $singleDay = filled($startDate) && $startDate === $endDate;

        if (! (Absence::allowsHours($this->input('type')) && $singleDay)) {
            $merge['start_time'] = null;
            $merge['end_time'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Al crear, null = "Toda la empresa" (fan-out por trabajador); al editar, obligatorio
            'user_id' => [$this->isMethod('post') ? 'nullable' : 'required', Rule::exists('users', 'id')->where('role', User::ROLE_USER)],
            'type' => ['required', Rule::in(Absence::TYPES)],
            // Subtipo: obligatorio y coherente con el tipo se valida en withValidator
            'subtype' => ['nullable', Rule::in([
                Absence::SUBTYPE_PERSONAL, Absence::SUBTYPE_COMPANY,
                Absence::SUBTYPE_REGIONAL, Absence::SUBTYPE_NATIONAL,
                Absence::SUBTYPE_PERMIT, Absence::SUBTYPE_SICK,
                Absence::SUBTYPE_COMPENSATION, Absence::SUBTYPE_UNJUSTIFIED,
            ])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            // Ausencia parcial (por horas): ambas o ninguna; vacío = todo el día
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time', 'after:start_time'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Nombres de campo para los mensajes de validación (según el idioma).
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user_id' => __('app.absences.worker'),
            'type' => __('app.absences.type'),
            'subtype' => __('app.absences.subtype'),
            'start_date' => __('app.absences.from'),
            'end_date' => __('app.absences.to'),
            'start_time' => __('app.absences.start_time'),
            'end_time' => __('app.absences.end_time'),
            'note' => __('app.absences.note'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // Solo comprobamos las reglas cruzadas si las básicas ya son válidas
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            // Todo tipo exige un subtipo coherente con él
            if (! in_array($this->input('subtype'), Absence::subtypesFor($this->input('type')), true)) {
                $validator->errors()->add('subtype', __('app.absences.subtype_required'));

                return;
            }

            // Solape con otra ausencia del mismo trabajador. El fan-out de "toda la
            // empresa" (user_id null al crear) comprueba por trabajador en el
            // controlador, no aquí.
            $userId = $this->input('user_id');

            if ($userId !== null && Absence::hasOverlap(
                (int) $userId,
                $this->input('start_date'),
                $this->input('end_date'),
                $this->input('start_time'),
                $this->input('end_time'),
                $this->route('absence')?->id,
            )) {
                $validator->errors()->add('start_date', __('app.absences.overlap'));

                return;
            }

            // Coherencia: una ausencia (no-trabajo) no puede solaparse con fichajes
            // (trabajo). Impide contradicciones como "compensación" sobre horas fichadas.
            if ($userId !== null && Absence::overlapsTimeEntry(
                (int) $userId,
                $this->input('start_date'),
                $this->input('end_date'),
                $this->input('start_time'),
                $this->input('end_time'),
            )) {
                $validator->errors()->add('start_date', __('app.absences.entry_conflict'));
            }
        });
    }
}
