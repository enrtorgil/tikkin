<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompensationRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Absence;
use App\Models\HoursAdjustment;
use App\Models\User;
use App\Support\Avatar;
use App\Support\Demo;
use App\Support\HoursBalance;
use App\Support\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function index(): View
    {
        return view('panel.users.index');
    }

    /**
     * Datos server-side para la DataTable de usuarios.
     */
    public function data(): JsonResponse
    {
        $users = User::query()->select([
            'id', 'name', 'email', 'nif', 'avatar_path', 'role', 'active', 'contract_hours', 'contract_period',
            'working_days', 'working_days_per_week',
        ]);

        return DataTables::eloquent($users)
            ->addColumn('contract', function (User $user) {
                if ($user->contract_hours === null) {
                    return '—';
                }

                $period = __('app.users.period_short.'.$user->contract_period);
                $hours = rtrim(rtrim(number_format((float) $user->contract_hours, 2, ',', '.'), '0'), ',');

                return $hours." h/{$period}".$this->patternSuffix($user);
            })
            ->editColumn('name', fn (User $user) => view('panel.users.partials.name', ['user' => $user])->render())
            ->editColumn('role', fn (User $user) => view('panel.users.partials.role-badge', ['user' => $user])->render())
            ->editColumn('active', fn (User $user) => view('panel.users.partials.active-badge', ['user' => $user])->render())
            ->addColumn('actions', fn (User $user) => view('panel.users.partials.actions', ['user' => $user])->render())
            ->rawColumns(['name', 'role', 'active', 'actions'])
            ->toJson();
    }

    /**
     * Patrón de trabajo para la columna de contrato, solo si NO es el estándar L–V:
     * así el admin localiza de un vistazo a quien tiene jornada distinta.
     */
    private function patternSuffix(User $user): string
    {
        if ($user->hasRotatingPattern()) {
            return ' - '.__('app.users.pattern_rotating_short', ['days' => $user->effectiveDaysPerWeek()]);
        }

        $days = $user->effectiveWorkingDays();

        if ($days === User::DEFAULT_WORKING_DAYS) {
            return '';
        }

        return ' - '.implode(' ', array_map(fn (string $day) => __('app.users.weekday_initials.'.$day), $days));
    }

    public function create(): View
    {
        return view('panel.users.create', ['user' => new User]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['active'] = $request->boolean('active');
        unset($data['avatar'], $data['remove_avatar'], $data['work_pattern']);
        $data = $this->scrubByRole($data);

        $user = User::create($data);
        Avatar::apply($user, $request->file('avatar'), $request->boolean('remove_avatar'));

        return redirect()->route('panel.users.index')
            ->with('status', __('app.users.created'));
    }

    public function edit(User $user): View
    {
        $this->ensureCanManage($user);

        return view('panel.users.edit', ['user' => $user]);
    }

    /**
     * Bolsa de horas del trabajador: saldo acumulado desde su fecha de corte,
     * coherente con los informes (misma clase WorkerReport por debajo).
     */
    public function balance(User $user): View
    {
        $this->ensureCanManage($user);

        return view('panel.users.balance', [
            'user' => $user,
            'balance' => new HoursBalance($user),
        ]);
    }

    /**
     * Registra una liquidación de la bolsa: horas pagadas o corrección manual.
     *
     * Las compensaciones NO se registran aquí: son ausencias de subtipo «compensación»,
     * que excusan el objetivo del día y gastan el saldo a la vez. Anotarlas como ajuste
     * restaría el día dos veces (por el ajuste y por el objetivo no cubierto).
     *
     * La fecha debe caer dentro del período que computa la bolsa [fecha de corte, hoy];
     * fuera de él, el ajuste se guardaría pero no sumaría al saldo ni sería visible.
     */
    public function storeAdjustment(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($user);

        $balance = new HoursBalance($user);

        $data = $request->validate([
            'date' => [
                'required', 'date',
                'after_or_equal:'.$balance->since->toDateString(),
                'before_or_equal:'.now()->toDateString(),
            ],
            'hours' => ['required', 'numeric', 'between:-9999.99,9999.99', 'not_in:0'],
            'kind' => ['required', Rule::in(HoursAdjustment::KINDS)],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [], ['date' => __('app.balance.adjustment_date')]);

        HoursAdjustment::create($data + ['user_id' => $user->id, 'created_by' => Impersonation::actorId()]);

        return redirect()->route('panel.users.balance', $user)
            ->with('status', __('app.balance.adjustment_added'));
    }

    /**
     * Compensar sin salir de la bolsa produce el mismo registro que hacerlo desde
     * Ausencias: la misma ausencia de subtipo «compensación», con el tipo ya fijado.
     */
    public function storeCompensation(CompensationRequest $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($user);

        Absence::create($request->validated() + ['created_by' => Impersonation::actorId()]);

        return redirect()->route('panel.users.balance', $user)
            ->with('status', __('app.balance.compensation_added'));
    }

    public function destroyAdjustment(User $user, HoursAdjustment $adjustment): RedirectResponse
    {
        $this->ensureCanManage($user);
        abort_unless($adjustment->user_id === $user->id, 404);

        $adjustment->delete();

        return redirect()->route('panel.users.balance', $user)
            ->with('status', __('app.balance.adjustment_deleted'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($user);

        if (Demo::protects($user)) {
            return back()->withInput()->withErrors(['name' => __('app.demo.locked')]);
        }

        $data = $request->validated();
        $data['active'] = $request->boolean('active');
        unset($data['avatar'], $data['remove_avatar'], $data['work_pattern']);

        // Credenciales en blanco = conservar las actuales
        foreach (['password', 'pin'] as $credential) {
            if (blank($data[$credential] ?? null)) {
                unset($data[$credential]);
            }
        }

        // Evitar que un admin se bloquee a sí mismo
        if ($user->is($request->user()) && (! $data['active'] || $data['role'] === User::ROLE_USER)) {
            return back()->withInput()
                ->withErrors(['active' => __('app.users.cannot_demote_self')]);
        }

        $data = $this->scrubByRole($data);

        $user->update($data);
        Avatar::apply($user, $request->file('avatar'), $request->boolean('remove_avatar'));

        return redirect()->route('panel.users.index')
            ->with('status', __('app.users.updated'));
    }

    /**
     * Activar/desactivar sin borrar histórico.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->ensureCanManage($user);

        if (Demo::protects($user)) {
            return back()->withErrors(['active' => __('app.demo.locked')]);
        }

        if ($user->is($request->user())) {
            return back()->withErrors(['active' => __('app.users.cannot_deactivate_self')]);
        }

        $user->update(['active' => ! $user->active]);

        return back()->with('status', $user->active
                ? __('app.users.activated', ['name' => $user->name])
                : __('app.users.deactivated', ['name' => $user->name]));
    }

    /**
     * Cada rol usa solo su bloque, así que los campos del otro se descartan (null)
     * para no persistir datos que no le corresponden aunque el formulario los envíe:
     *   - user (trabajador): NIF + PIN y contrato/turnos; sin email ni contraseña.
     *   - admin / superadmin: email + contraseña; sin NIF/PIN ni contrato/turnos.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scrubByRole(array $data): array
    {
        $workerOnly = ['nif', 'pin', 'contract_hours', 'contract_period', 'working_days', 'working_days_per_week', 'auto_close_time', 'max_shift_duration', 'balance_opening', 'balance_since'];
        $adminOnly = ['email', 'password'];

        $discard = ($data['role'] ?? null) === User::ROLE_USER ? $adminOnly : $workerOnly;

        foreach ($discard as $field) {
            $data[$field] = null;
        }

        return $data;
    }

    /**
     * Un admin no puede gestionar superadmins.
     */
    private function ensureCanManage(User $target): void
    {
        if ($target->isSuperadmin() && ! auth()->user()->isSuperadmin()) {
            abort(403);
        }
    }
}
