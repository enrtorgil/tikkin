<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\Impersonation;
use App\Support\Navigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Orden del menú lateral, personal de cada admin. Suplantando se bloquea: el menú
 * visible es el del suplantado y se le cambiarían sus preferencias.
 */
class NavOrderController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        abort_if(Impersonation::active(), 403);

        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['array'],
            'order.*.*' => ['string'],
        ]);

        $user = $request->user();

        $order = [];
        foreach (array_keys(Navigation::SECTIONS) as $section) {
            $order[$section] = Navigation::order($section, $validated['order'][$section] ?? [], $user);
        }

        $user->nav_order = $order;
        $user->save();

        return response()->json(['order' => $order]);
    }

    public function destroy(Request $request): JsonResponse
    {
        abort_if(Impersonation::active(), 403);

        $user = $request->user();
        $user->nav_order = null;
        $user->save();

        $request->session()->flash('status', __('app.nav.reorder_restored'));

        return response()->json(['order' => null]);
    }
}
