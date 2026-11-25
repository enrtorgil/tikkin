<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\User;
use App\Support\UserAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Solo superadmin: dice desde qué IP y con qué dispositivo entra cada persona,
 * más de lo que un admin necesita saber de sus compañeros.
 */
class AccessLogController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        return view('panel.access-logs.index', [
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'active']),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        $logs = AccessLog::query()
            ->leftJoin('users', 'users.id', '=', 'access_logs.user_id')
            ->leftJoin('users as targets', 'targets.id', '=', 'access_logs.target_user_id')
            ->select([
                'access_logs.id', 'access_logs.user_id', 'access_logs.identifier', 'access_logs.event',
                'access_logs.target_user_id', 'access_logs.ip', 'access_logs.user_agent', 'access_logs.created_at',
                'users.name as user_name', 'users.role as user_role',
                'targets.name as target_name', 'targets.role as target_role',
            ])
            ->when($request->filled('user_id'), fn ($query) => $query->where('access_logs.user_id', $request->integer('user_id')))
            ->when($request->filled('event') && in_array($request->input('event'), AccessLog::EVENTS, true),
                fn ($query) => $query->where('access_logs.event', $request->input('event')))
            ->when($request->filled('from'), fn ($query) => $query->where('access_logs.created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn ($query) => $query->where('access_logs.created_at', '<=', $request->date('to')->endOfDay()));

        return DataTables::eloquent($logs)
            ->editColumn('created_at', fn (AccessLog $log) => $log->created_at->format('d/m/Y H:i:s'))
            ->addColumn('who', fn (AccessLog $log) => view('panel.access-logs.partials.who', ['log' => $log])->render())
            ->addColumn('event_label', fn (AccessLog $log) => view('panel.access-logs.partials.event-badge', ['log' => $log])->render())
            ->editColumn('ip', fn (AccessLog $log) => $log->ip ?? '—')
            ->addColumn('device', fn (AccessLog $log) => view('panel.access-logs.partials.device', [
                'summary' => UserAgent::summarize($log->user_agent), 'agent' => $log->user_agent,
            ])->render())
            ->filterColumn('who', fn ($query, $keyword) => $query
                ->where('users.name', 'like', "%{$keyword}%")
                ->orWhere('access_logs.identifier', 'like', "%{$keyword}%"))
            ->setRowClass(fn (AccessLog $log) => $log->event === AccessLog::FAILED ? 'row-pending' : '')
            ->rawColumns(['who', 'event_label', 'device'])
            ->orderColumn('created_at', 'access_logs.created_at $1')
            ->toJson();
    }
}
