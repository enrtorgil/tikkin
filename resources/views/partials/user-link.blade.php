@php($editable = !empty($id) && ($role !== \App\Models\User::ROLE_SUPERADMIN || auth()->user()->isSuperadmin()))
@php($weight = $weight ?? 'font-medium')

@if ($editable)
    <a href="{{ route('panel.users.edit', $id) }}"
        class="{{ $weight }} text-neutral-900 transition hover:text-brand-600 dark:text-white dark:hover:text-brand-400">{{ $name }}</a>
@else
    <span class="{{ $weight }} text-neutral-900 dark:text-white">{{ $name }}</span>
@endif
