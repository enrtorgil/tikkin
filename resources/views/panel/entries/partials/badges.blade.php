{{-- Estado principal (uno) + modificador "Corregido" si aplica --}}
<span class="inline-flex flex-wrap gap-1 whitespace-nowrap">
    @if ($entry->isOpen())
        <span
            class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-200 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/25">
            <span class="size-1.5 rounded-full bg-green-500"></span> {{ __('app.entries.open') }}
        </span>
    @elseif ($entry->isBreak())
        <span
            class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30">
            <span class="size-1.5 rounded-full bg-amber-500"></span> {{ __('app.entries.paused') }}
        </span>
    @elseif ($entry->closed_automatically)
        <span
            class="inline-flex rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30">
            {{ __('app.entries.auto_closed') }}
        </span>
    @else
        <span
            class="inline-flex rounded-md bg-neutral-100 px-2 py-0.5 text-xs font-medium text-neutral-600 ring-1 ring-inset ring-neutral-200 dark:bg-neutral-800 dark:text-neutral-400 dark:ring-neutral-700">
            {{ __('app.entries.completed') }}
        </span>
    @endif
    @if ($entry->edited_by)
        <span
            class="inline-flex rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-300 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/30">
            {{ __('app.entries.edited') }}
        </span>
    @endif
</span>
