@php($canManage = ! $user->isSuperadmin() || auth()->user()->isSuperadmin())

@if ($canManage)
    <div class="flex justify-end" data-actions-menu>
        <button type="button" data-actions-toggle aria-haspopup="true" aria-expanded="false"
                title="{{ __('app.common.options') }}" aria-label="{{ __('app.common.options') }}"
                class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 transition hover:text-neutral-700 dark:text-neutral-400 dark:hover:text-neutral-200">
            <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 14a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z"/>
            </svg>
        </button>

        <div data-actions-panel
             class="fixed z-50 hidden min-w-44 overflow-hidden rounded-lg border border-neutral-200 bg-white py-1 text-left shadow-lg shadow-neutral-950/10 dark:border-neutral-700 dark:bg-neutral-900 dark:shadow-black/40">
            <a href="{{ route('panel.users.edit', $user) }}"
               class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/>
                </svg>
                {{ __('app.users.edit') }}
            </a>

            @unless ($user->isAdmin())
                <a href="{{ route('panel.users.balance', $user) }}"
                   class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                    {{ __('app.users.view_balance') }}
                </a>
            @endunless

            @unless ($user->is(auth()->user()))
                @php($label = $user->active ? __('app.users.deactivate') : __('app.users.activate'))
                <form method="POST" action="{{ route('panel.users.toggleActive', $user) }}"
                      data-confirm="{{ __('app.users.confirm_toggle', ['action' => mb_strtolower($label), 'name' => $user->name]) }}" @if ($user->active) data-confirm-variant="danger" @endif>
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm transition {{ $user->active
                                ? 'text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10'
                                : 'text-green-600 hover:bg-green-50 hover:text-green-700 dark:text-green-400 dark:hover:bg-green-500/10' }}">
                        @if ($user->active)
                            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                        @else
                            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                            </svg>
                        @endif
                        {{ $label }}
                    </button>
                </form>
            @endunless
        </div>
    </div>
@endif
