<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\AbsenceRequest;
use App\Models\Absence;
use App\Models\User;
use App\Support\AbsenceCalendar;
use App\Support\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AbsenceController extends Controller
{
    public function index(): View
    {
        return view('panel.absences.index', ['workers' => $this->workers()]);
    }

    /**
     * Datos server-side de la tabla de ausencias.
     */
    public function data(): JsonResponse
    {
        $absences = Absence::query()
            ->leftJoin('users', 'users.id', '=', 'absences.user_id')
            ->select([
                'absences.id', 'absences.user_id', 'absences.type', 'absences.subtype',
                'absences.start_date', 'absences.end_date',
                'absences.start_time', 'absences.end_time', 'absences.note',
                'users.name as worker', 'users.role as worker_role',
            ]);

        return DataTables::eloquent($absences)
            ->editColumn('worker', fn (Absence $absence) => $absence->isCompanyWide()
                    ? '<span class="text-neutral-500 dark:text-neutral-400">'.e(__('app.absences.all_company')).'</span>'
                    : view('partials.user-link', [
                        'id' => $absence->user_id, 'name' => $absence->worker, 'role' => $absence->worker_role,
                    ])->render())
            ->editColumn('type', fn (Absence $absence) => view('panel.absences.partials.type-badge', ['absence' => $absence])->render())
            ->addColumn('range', function (Absence $absence) {
                $range = $absence->end_date->ne($absence->start_date)
                    ? $absence->start_date->format('d/m/Y').' → '.$absence->end_date->format('d/m/Y')
                    : $absence->start_date->format('d/m/Y');

                $span = $absence->isPartial()
                    ? substr($absence->start_time, 0, 5).'–'.substr($absence->end_time, 0, 5)
                    : __('app.absences.all_day');

                return $range.' - '.$span;
            })
            ->addColumn('actions', fn (Absence $absence) => view('panel.absences.partials.actions', ['absence' => $absence])->render())
            ->rawColumns(['worker', 'type', 'actions'])
            ->orderColumn('range', 'absences.start_date $1')
            ->toJson();
    }

    public function create(): View
    {
        return view('panel.absences.create', [
            'absence' => new Absence,
            'workers' => $this->workers(),
        ]);
    }

    public function store(AbsenceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by'] = Impersonation::actorId();

        // Trabajador concreto: una sola ausencia
        if ($data['user_id'] !== null) {
            Absence::create($data);

            return redirect()->route('panel.absences.index')
                ->with('status', __('app.absences.created'));
        }

        // "Toda la empresa": una ausencia por cada trabajador activo, omitiendo
        // (y avisando de) los que ya tienen una ausencia que se solapa esos días.
        [$created, $skipped] = $this->fanOut($data);

        $message = __('app.absences.created_for', ['count' => $created]);
        if ($skipped !== []) {
            $message .= ' '.__('app.absences.skipped_conflicts', ['names' => implode(', ', $skipped)]);
        }

        return redirect()->route('panel.absences.index')->with('status', $message);
    }

    /**
     * Crea la ausencia para cada trabajador activo, salvo los que ya tienen otra
     * que se solapa esos días. Devuelve [creadas, nombres omitidos].
     *
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: list<string>}
     */
    private function fanOut(array $data): array
    {
        $workers = User::query()
            ->where('role', User::ROLE_USER)
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $created = 0;
        $skipped = [];

        foreach ($workers as $worker) {
            $start = $data['start_date'];
            $end = $data['end_date'];
            $startTime = $data['start_time'] ?? null;
            $endTime = $data['end_time'] ?? null;

            // Omitir a quien ya tenga una ausencia que se solape o fichajes esos días
            // (no se puede marcar ausencia sobre horas trabajadas).
            if (Absence::hasOverlap($worker->id, $start, $end, $startTime, $endTime)
                || Absence::overlapsTimeEntry($worker->id, $start, $end, $startTime, $endTime)) {
                $skipped[] = $worker->name;

                continue;
            }

            Absence::create(['user_id' => $worker->id] + $data);
            $created++;
        }

        return [$created, $skipped];
    }

    public function edit(Absence $absence): View
    {
        return view('panel.absences.edit', [
            'absence' => $absence,
            'workers' => $this->workers(),
        ]);
    }

    public function update(AbsenceRequest $request, Absence $absence): RedirectResponse
    {
        $absence->update($request->validated());

        return redirect()->route('panel.absences.index')
            ->with('status', __('app.absences.updated'));
    }

    public function destroy(Absence $absence): RedirectResponse
    {
        $absence->delete();

        return back()->with('status', __('app.absences.deleted'));
    }

    /**
     * PDF del calendario anual de vacaciones/festivos de un trabajador, coloreado
     * por subtipo (personal/empresa/regional/nacional). Rescatado del ERP (main).
     */
    public function calendarPdf(Request $request): Response
    {
        $data = $request->validate([
            'worker_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_USER)],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);

        return AbsenceCalendar::pdf(User::findOrFail($data['worker_id']), (int) $data['year']);
    }

    /**
     * Trabajadores para el desplegable del formulario.
     *
     * @return Collection<int, User>
     */
    private function workers(): Collection
    {
        return User::query()->where('role', User::ROLE_USER)->orderBy('name')->get(['id', 'name', 'active']);
    }
}
