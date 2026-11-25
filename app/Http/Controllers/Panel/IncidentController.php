<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\TimeEntry;
use App\Models\TimeEntryIncident;
use App\Support\Impersonation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class IncidentController extends Controller
{
    public function index(): View
    {
        return view('panel.incidents.index', [
            'pendingCount' => TimeEntryIncident::query()
                ->where('status', TimeEntryIncident::STATUS_PENDING)
                ->count(),
        ]);
    }

    /**
     * Registro de trazabilidad: las incidencias nunca se editan ni se borran.
     * Las solicitudes pendientes de los trabajadores se aprueban o rechazan desde aquí.
     */
    public function data(): JsonResponse
    {
        $incidents = TimeEntryIncident::query()
            ->join('users as workers', 'workers.id', '=', 'time_entry_incidents.user_id')
            ->leftJoin('users as authors', 'authors.id', '=', 'time_entry_incidents.created_by')
            ->select([
                'time_entry_incidents.id', 'time_entry_incidents.action', 'time_entry_incidents.status',
                'time_entry_incidents.reason',
                'time_entry_incidents.old_clock_in', 'time_entry_incidents.old_clock_out',
                'time_entry_incidents.new_clock_in', 'time_entry_incidents.new_clock_out',
                'time_entry_incidents.created_at', 'time_entry_incidents.user_id',
                'workers.name as worker', 'workers.role as worker_role', 'authors.name as author',
            ]);

        return DataTables::eloquent($incidents)
            ->editColumn('worker', fn (TimeEntryIncident $incident) => view('partials.user-link', [
                'id' => $incident->user_id, 'name' => $incident->worker, 'role' => $incident->worker_role,
            ])->render())
            ->editColumn('created_at', fn (TimeEntryIncident $incident) => $incident->created_at->format('d/m/Y H:i'))
            ->editColumn('author', fn (TimeEntryIncident $incident) => view('panel.incidents.partials.author', ['incident' => $incident])->render())
            ->editColumn('action', fn (TimeEntryIncident $incident) => view('panel.incidents.partials.action-badge', ['incident' => $incident])->render())
            ->editColumn('status', fn (TimeEntryIncident $incident) => view('panel.incidents.partials.status-badge', ['incident' => $incident])->render())
            ->addColumn('before', fn (TimeEntryIncident $incident) => $this->range($incident->old_clock_in, $incident->old_clock_out))
            ->addColumn('after', fn (TimeEntryIncident $incident) => $incident->action === TimeEntryIncident::ACTION_DELETE
                    ? __('app.incidents.deleted_entry')
                    : $this->range($incident->new_clock_in, $incident->new_clock_out))
            ->addColumn('actions', fn (TimeEntryIncident $incident) => view('panel.incidents.partials.actions', ['incident' => $incident])->render())
            ->setRowClass(fn (TimeEntryIncident $incident) => $incident->isPending() ? 'row-pending' : 'row-resolved')
            ->rawColumns(['worker', 'action', 'status', 'author', 'actions'])
            ->orderColumn('created_at', 'time_entry_incidents.created_at $1')
            ->toJson();
    }

    /**
     * Aprueba una solicitud pendiente y aplica el cambio sobre el fichaje.
     */
    public function approve(Request $request, TimeEntryIncident $incident): RedirectResponse
    {
        abort_unless($incident->isPending(), 404);

        // TODAS las comprobaciones van dentro de la transacción y sobre filas
        // bloqueadas: entre que la ruta carga la incidencia y se aplica el cambio,
        // otro admin (u otra pestaña) puede haberla resuelto ya o haber tocado el
        // fichaje. Comprobar fuera y actuar dentro duplicaba altas y pisaba ediciones.
        $error = DB::transaction(function () use ($incident, $request) {
            $incident = TimeEntryIncident::query()->lockForUpdate()->find($incident->id);

            if ($incident === null || ! $incident->isPending()) {
                return 'app.incidents.already_resolved';
            }

            $entry = $incident->time_entry_id === null
                ? null
                : TimeEntry::query()->lockForUpdate()->find($incident->time_entry_id);

            if ($incident->action === TimeEntryIncident::ACTION_EDIT && $entry === null) {
                return 'app.incidents.entry_missing';
            }

            // El fichaje no puede haber cambiado desde que se pidió la corrección:
            // aplicar la solicitud pisaría en silencio la edición del admin, y el
            // "antes" que se le enseñó al aprobar ya no sería el estado real.
            if ($entry !== null && ! $this->matchesSnapshot($incident, $entry)) {
                return 'app.incidents.entry_changed';
            }

            $addsWork = in_array($incident->action, [TimeEntryIncident::ACTION_EDIT, TimeEntryIncident::ACTION_CREATE], true);

            // Fin del tramo que ocupará el fichaje. Al adelantar la entrada de un turno
            // abierto la salida no la pone la solicitud: es la que tenga el fichaje
            // ahora (null si sigue en curso → hasta este momento).
            $newEnd = $incident->onlyAdjustsStart() ? $entry->clock_out : $incident->new_clock_out;

            // Aprobar un alta o corrección no debe solapar otro fichaje del trabajador
            if ($addsWork
                && TimeEntry::overlapping($incident->user_id, $incident->new_clock_in, $newEnd, $entry?->id)->exists()) {
                return 'app.entries.overlap';
            }

            // Ni poner trabajo sobre una ausencia registrada: inflaría el saldo, porque la
            // ausencia ya baja el objetivo de ese día.
            if ($addsWork
                && Absence::coveringRange($incident->user_id, $incident->new_clock_in, $newEnd ?? now()) !== null) {
                return 'app.entries.absence_conflict';
            }

            if ($incident->action === TimeEntryIncident::ACTION_EDIT) {
                $entry->update([
                    'clock_in' => $incident->new_clock_in,
                    // Turno en curso: si el trabajador ha fichado la salida mientras la
                    // solicitud esperaba, no se la borramos poniéndole null.
                    'clock_out' => $incident->onlyAdjustsStart() ? $entry->clock_out : $incident->new_clock_out,
                    'edited_by' => $request->user()->id,
                ]);
            } elseif ($incident->action === TimeEntryIncident::ACTION_CREATE) {
                // Alta de fichaje olvidado
                $created = TimeEntry::create([
                    'user_id' => $incident->user_id,
                    'clock_in' => $incident->new_clock_in,
                    'clock_out' => $incident->new_clock_out,
                    'end_reason' => $incident->new_clock_out ? TimeEntry::END_SHIFT : null,
                    'edited_by' => $request->user()->id,
                ]);
                $incident->time_entry_id = $created->id;
            } else {
                // La FK (SET NULL) desvincula la incidencia sin borrarla
                $entry?->delete();
            }

            $incident->update([
                'status' => TimeEntryIncident::STATUS_APPROVED,
                'resolved_by' => Impersonation::actorId(),
                'resolved_at' => now(),
            ]);

            return null;
        });

        return $error === null
            ? back()->with('status', __('app.incidents.approved_ok'))
            : back()->withErrors(['incident' => __($error)]);
    }

    /**
     * ¿El fichaje sigue como estaba cuando se pidió la corrección? Se compara con el
     * snapshot `old_*` que guarda la incidencia; si no cuadra, alguien lo cambió
     * entre medias y la solicitud se ha quedado obsoleta.
     */
    private function matchesSnapshot(TimeEntryIncident $incident, TimeEntry $entry): bool
    {
        $same = fn (?Carbon $a, ?Carbon $b) => $a === null || $b === null
            ? $a === null && $b === null
            : $a->equalTo($b);

        // Corrección de la entrada de un turno en curso: la salida no se compara
        // porque llegará después por el camino normal, sin invalidar la solicitud.
        return $same($incident->old_clock_in, $entry->clock_in)
            && ($incident->onlyAdjustsStart() || $same($incident->old_clock_out, $entry->clock_out));
    }

    /**
     * Rechaza una solicitud pendiente: el fichaje queda intacto.
     */
    public function reject(Request $request, TimeEntryIncident $incident): RedirectResponse
    {
        abort_unless($incident->isPending(), 404);

        $incident->update([
            'status' => TimeEntryIncident::STATUS_REJECTED,
            'resolved_by' => Impersonation::actorId(),
            'resolved_at' => now(),
        ]);

        return back()->with('status', __('app.incidents.rejected_ok'));
    }

    private function range($in, $out): string
    {
        if (! $in) {
            return __('app.incidents.none');
        }

        return $in->format('d/m/Y H:i').' → '.($out?->format('d/m/Y H:i') ?? '…');
    }
}
