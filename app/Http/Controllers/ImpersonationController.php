<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ImpersonationController extends Controller
{
    /** Lista de usuarios a los que el superadmin puede suplantar. */
    public function index(): View
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        return view('panel.impersonate.index', [
            'users' => User::query()
                ->where('active', true)
                ->where('role', '!=', User::ROLE_SUPERADMIN)
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function start(User $user): RedirectResponse
    {
        abort_unless(Impersonation::allows(auth()->user(), $user), 403);

        Impersonation::start(auth()->user(), $user);

        return redirect()
            ->route($user->isAdmin() ? 'panel.dashboard' : 'clock.show')
            ->with('status', __('app.impersonation.started', ['name' => $user->name]));
    }

    public function stop(): RedirectResponse
    {
        $impersonator = Impersonation::stop();

        if ($impersonator === null) {
            return redirect()->route('clock.show');
        }

        return redirect()->route('panel.impersonate.index')
            ->with('status', __('app.impersonation.stopped'));
    }
}
