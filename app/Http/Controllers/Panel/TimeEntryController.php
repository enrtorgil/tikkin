<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class TimeEntryController extends Controller
{
    public function index(): View
    {
        return view('panel.entries.index', [
            'workers' => User::query()
                ->where('role', User::ROLE_USER)
                ->orderBy('name')
                ->get(['id', 'name', 'active']),
        ]);
    }

    /**
     * Datos server-side del histórico, con filtros de trabajador y rango de fechas.
     */
    public function data(Request $request): JsonResponse
    {
        $entries = TimeEntry::query()
            ->join('users', 'users.id', '=', 'time_entries.user_id')
            ->select([
                'time_entries.id', 'time_entries.user_id', 'time_entries.clock_in', 'time_entries.clock_out',
                'time_entries.end_reason', 'time_entries.closed_automatically', 'time_entries.edited_by',
                'time_entries.impersonated_by', 'time_entries.notes',
                'users.name as worker', 'users.role as worker_role',
            ])
            ->when($request->filled('worker_id'), fn ($query) => $query->where('time_entries.user_id', $request->integer('worker_id')))
            ->when($request->filled('from'), fn ($query) => $query->where('time_entries.clock_in', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($query) => $query->where('time_entries.clock_in', '<=', $request->date('to')->endOfDay()));

        return DataTables::eloquent($entries)
            ->editColumn('worker', fn (TimeEntry $entry) => view('partials.user-link', [
                'id' => $entry->user_id, 'name' => $entry->worker, 'role' => $entry->worker_role,
            ])->render())
            ->editColumn('clock_in', fn (TimeEntry $entry) => $entry->clock_in->format('d/m/Y H:i'))
            ->editColumn('clock_out', fn (TimeEntry $entry) => $entry->clock_out?->format('d/m/Y H:i'))
            ->addColumn('duration', function (TimeEntry $entry) {
                $minutes = intdiv($entry->durationInSeconds(), 60);

                return sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
            })
            ->addColumn('badges', fn (TimeEntry $entry) => view('panel.entries.partials.badges', ['entry' => $entry])->render())
            ->addColumn('actions', fn (TimeEntry $entry) => view('panel.entries.partials.actions', ['entry' => $entry])->render())
            ->rawColumns(['worker', 'badges', 'actions'])
            ->orderColumn('clock_in', 'time_entries.clock_in $1')
            ->toJson();
    }

    /**
     * Corrección administrativa: siempre genera una incidencia con el antes y el después.
     */
    public function update(Request $request, TimeEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'clock_in' => ['required', 'date'],
            'clock_out' => ['nullable', 'date', 'after:clock_in'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $old = ['clock_in' => $entry->clock_in, 'clock_out' => $entry->clock_out];

        $entry->fill([
            'clock_in' => $validated['clock_in'],
            'clock_out' => $validated['clock_out'] ?? null,
        ]);

        if (! $entry->isDirty(['clock_in', 'clock_out'])) {
            return back()->withErrors(['reason' => __('app.entries.nothing_changed')]);
        }

        // No permitir que la corrección solape otro fichaje del mismo trabajador
        if (TimeEntry::overlapping($entry->user_id, $entry->clock_in, $entry->clock_out, $entry->id)->exists()) {
            return back()->withErrors(['clock_in' => __('app.entries.overlap')]);
        }

        // Ni que ponga trabajo encima de una ausencia registrada (no-trabajo)
        if (Absence::coveringRange($entry->user_id, $entry->clock_in, $entry->clock_out ?? now()) !== null) {
            return back()->withErrors(['clock_in' => __('app.entries.absence_conflict')]);
        }

        DB::transaction(function () use ($entry, $old, $validated, $request) {
            $entry->edited_by = $request->user()->id;
            $entry->save();

            // Corrección directa: nace ya aplicada (aprobada por el propio admin)
            TimeEntryIncident::create([
                'time_entry_id' => $entry->id,
                'user_id' => $entry->user_id,
                'created_by' => Impersonation::actorId(),
                'action' => TimeEntryIncident::ACTION_EDIT,
                'status' => TimeEntryIncident::STATUS_APPROVED,
                'resolved_by' => Impersonation::actorId(),
                'resolved_at' => now(),
                'reason' => $validated['reason'],
                'old_clock_in' => $old['clock_in'],
                'old_clock_out' => $old['clock_out'],
                'new_clock_in' => $entry->clock_in,
                'new_clock_out' => $entry->clock_out,
            ]);
        });

        return back()->with('status', __('app.entries.updated'));
    }

    /**
     * Eliminación administrativa: la incidencia conserva todos los datos del fichaje.
     */
    public function destroy(Request $request, TimeEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($entry, $validated) {
            TimeEntryIncident::create([
                'time_entry_id' => $entry->id,
                'user_id' => $entry->user_id,
                'created_by' => Impersonation::actorId(),
                'action' => TimeEntryIncident::ACTION_DELETE,
                'status' => TimeEntryIncident::STATUS_APPROVED,
                'resolved_by' => Impersonation::actorId(),
                'resolved_at' => now(),
                'reason' => $validated['reason'],
                'old_clock_in' => $entry->clock_in,
                'old_clock_out' => $entry->clock_out,
            ]);

            $entry->delete();
        });

        return back()->with('status', __('app.entries.deleted'));
    }
}
