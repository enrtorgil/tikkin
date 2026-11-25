@if ($summary)
    <span title="{{ $agent }}" class="text-neutral-600 dark:text-neutral-300">{{ $summary }}</span>
@else
    <span class="text-neutral-400 dark:text-neutral-500">—</span>
@endif
