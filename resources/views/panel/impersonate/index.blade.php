@extends('layouts.app')

@section('title', __('app.impersonation.view_as') . ' · ' . __('app.brand'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.impersonation.view_as') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.impersonation.subtitle') }}</p>
    </div>

    <div
        class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <label class="relative block border-b border-neutral-100 dark:border-neutral-800">
            <svg class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-neutral-500 dark:text-neutral-400"
                fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
            </svg>
            <input type="search" data-impersonate-filter autofocus placeholder="{{ __('app.impersonation.search') }}"
                class="w-full border-0 bg-transparent py-3 pl-11 pr-4 text-sm text-neutral-900 placeholder:text-neutral-400 focus:outline-none dark:text-white dark:placeholder:text-neutral-500">
        </label>

        @forelse ($users as $user)
            <div data-impersonate-row data-name="{{ Str::lower($user->name . ' ' . $user->nif . ' ' . $user->email) }}"
                class="flex items-center justify-between gap-3 border-b border-neutral-100 px-4 py-3 last:border-b-0 dark:border-neutral-800">
                <div class="flex min-w-0 items-center gap-3">
                    @include('partials.avatar', [
                        'name' => $user->name,
                        'url' => $user->avatarUrl(),
                        'class' => 'size-9',
                    ])
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-neutral-900 dark:text-white">{{ $user->name }}</p>
                        <p class="truncate text-xs text-neutral-500 dark:text-neutral-400">{{ $user->email ?: $user->nif }}
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    @include('panel.users.partials.role-badge', ['user' => $user])
                    <form method="POST" action="{{ route('panel.impersonate.start', $user) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                            {{ __('app.impersonation.enter') }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <p class="px-4 py-6 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.impersonation.empty') }}</p>
        @endforelse

        <p data-impersonate-empty class="hidden px-4 py-6 text-center text-sm text-neutral-500 dark:text-neutral-400">
            {{ __('app.impersonation.no_results') }}</p>
    </div>
@endsection

@push('scripts')
    <script>
        // Filtro instantáneo de la lista (nombre, NIF o email)
        (function() {
            const input = document.querySelector('[data-impersonate-filter]');
            if (!input) return;

            const rows = document.querySelectorAll('[data-impersonate-row]');
            const empty = document.querySelector('[data-impersonate-empty]');

            input.addEventListener('input', () => {
                const query = input.value.trim().toLowerCase();
                let shown = 0;

                rows.forEach(row => {
                    const match = row.dataset.name.includes(query);
                    row.classList.toggle('hidden', !match);
                    if (match) shown++;
                });

                empty?.classList.toggle('hidden', shown !== 0);
            });
        })();
    </script>
@endpush
