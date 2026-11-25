{{-- Si no hay usuario, se enseña lo tecleado: el NIF o email no existía. --}}
<span class="inline-flex items-center gap-1.5 whitespace-nowrap">
    @if ($log->user_id)
        @include('partials.user-link', ['id' => $log->user_id, 'name' => $log->user_name, 'role' => $log->user_role])
    @elseif ($log->identifier)
        <span class="font-mono text-xs text-neutral-500 dark:text-neutral-400">{{ $log->identifier }}</span>
    @else
        <span class="text-neutral-400 dark:text-neutral-500">{{ __('app.access_logs.unknown') }}</span>
    @endif

    @if ($log->target_user_id)
        <span class="text-neutral-400 dark:text-neutral-500">→</span>
        @include('partials.user-link', ['id' => $log->target_user_id, 'name' => $log->target_name, 'role' => $log->target_role])
    @endif
</span>
