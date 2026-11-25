@php($styles = [
    \App\Models\AccessLog::LOGIN => 'bg-green-50 text-green-700 ring-green-300 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/30',
    \App\Models\AccessLog::LOGOUT => 'bg-neutral-100 text-neutral-600 ring-neutral-300 dark:bg-neutral-800 dark:text-neutral-300 dark:ring-neutral-700',
    \App\Models\AccessLog::FAILED => 'bg-red-50 text-red-700 ring-red-300 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/30',
    \App\Models\AccessLog::IMPERSONATE_START => 'bg-amber-50 text-amber-700 ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30',
    \App\Models\AccessLog::IMPERSONATE_STOP => 'bg-amber-50 text-amber-700 ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30',
])

<span class="inline-flex whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $styles[$log->event] ?? $styles[\App\Models\AccessLog::LOGOUT] }}">
    {{ __('app.access_logs.events.'.$log->event) }}
</span>
