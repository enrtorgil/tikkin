@if ($incident->status === \App\Models\TimeEntryIncident::STATUS_PENDING)
    <span class="inline-flex rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30">
        {{ __('app.incidents.status_pending') }}
    </span>
@elseif ($incident->status === \App\Models\TimeEntryIncident::STATUS_REJECTED)
    <span class="inline-flex rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-300 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/30">
        {{ __('app.incidents.status_rejected') }}
    </span>
@else
    <span class="inline-flex rounded-md bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 dark:bg-neutral-800 dark:text-neutral-300 dark:ring-neutral-700">
        {{ __('app.incidents.status_approved') }}
    </span>
@endif
