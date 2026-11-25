@php(
    $styles = [
        'user' => 'bg-neutral-100 text-neutral-700 ring-neutral-300 dark:bg-neutral-800 dark:text-neutral-300 dark:ring-neutral-700',
        'admin' => 'bg-blue-50 text-blue-700 ring-blue-300 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/30',
        'superadmin' => 'bg-purple-50 text-purple-700 ring-purple-300 dark:bg-purple-500/10 dark:text-purple-400 dark:ring-purple-500/30'
    ]
)

<span
    class="inline-flex min-w-32 justify-center rounded-md px-3 py-1.5 text-xs font-medium ring-1 ring-inset {{ $styles[$user->role] ?? $styles['user'] }}">
    {{ __('app.users.roles.' . $user->role) }}
</span>
