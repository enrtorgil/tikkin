<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HandlesWorkPattern;
use App\Models\User;
use App\Support\Avatar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    use HandlesWorkPattern;

    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('nif')) {
            $this->merge(['nif' => strtoupper(trim($this->input('nif')))]);
        }

        $this->normalizeWorkPattern();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // Solo un superadmin puede crear/asignar el rol superadmin
        $allowedRoles = $this->user()->isSuperadmin()
            ? [User::ROLE_USER, User::ROLE_ADMIN, User::ROLE_SUPERADMIN]
            : [User::ROLE_USER, User::ROLE_ADMIN];

        return [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in($allowedRoles)],
            'active' => ['boolean'],
            'avatar' => Avatar::rules(),
            'remove_avatar' => ['nullable', 'boolean'],

            // Acceso de administración (obligatorio para admin/superadmin)
            'email' => [
                'nullable', 'email', 'max:255', Rule::unique('users', 'email'),
                Rule::requiredIf(fn () => in_array($this->input('role'), [User::ROLE_ADMIN, User::ROLE_SUPERADMIN], true)),
            ],
            'password' => [
                'nullable', 'string', 'min:8',
                Rule::requiredIf(fn () => in_array($this->input('role'), [User::ROLE_ADMIN, User::ROLE_SUPERADMIN], true)),
            ],

            // Acceso de fichaje (obligatorio para trabajadores)
            'nif' => [
                'nullable', 'string', 'max:20', Rule::unique('users', 'nif'),
                Rule::requiredIf(fn () => $this->input('role') === User::ROLE_USER),
            ],
            'pin' => [
                'nullable', 'digits:4',
                Rule::requiredIf(fn () => $this->input('role') === User::ROLE_USER),
            ],

            // Contrato y patrón de trabajo (días fijos o rotativo)
            'contract_hours' => ['nullable', 'numeric', 'min:0.5', 'max:999'],
            'contract_period' => ['nullable', 'required_with:contract_hours', Rule::in(User::CONTRACT_PERIODS)],
            ...$this->workPatternRules(),

            // Config de turnos por trabajador
            'auto_close_time' => ['nullable', 'date_format:H:i'],
            'max_shift_duration' => ['nullable', 'integer', 'min:15', 'max:2880'],

            // Bolsa de horas: saldo inicial (+/-) a una fecha de corte
            'balance_opening' => ['nullable', 'numeric', 'between:-9999.99,9999.99'],
            'balance_since' => ['nullable', 'date'],
        ];
    }
}
