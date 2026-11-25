@if ($incident->action === \App\Models\TimeEntryIncident::ACTION_DELETE)
    <span class="inline-flex rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-300 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/30">
        {{ __('app.incidents.delete') }}
    </span>
@elseif ($incident->action === \App\Models\TimeEntryIncident::ACTION_CREATE)
    <span class="inline-flex rounded-md bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-300 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/30">
        {{ __('app.incidents.create') }}
    </span>
@else
    <span class="inline-flex rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-300 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/30">
        {{ __('app.incidents.edit') }}
    </span>
@endif
