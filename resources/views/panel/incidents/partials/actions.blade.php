<div class="flex justify-end" data-actions-menu>
    <button type="button" data-actions-toggle aria-haspopup="true" aria-expanded="false"
            title="{{ __('app.common.options') }}" aria-label="{{ __('app.common.options') }}"
            class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 transition hover:text-neutral-700 dark:text-neutral-400 dark:hover:text-neutral-200">
        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M10 3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM10 14a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z"/>
        </svg>
    </button>

    <div data-actions-panel
         class="fixed z-50 hidden min-w-48 overflow-hidden rounded-lg border border-neutral-200 bg-white py-1 text-left shadow-lg shadow-neutral-950/10 dark:border-neutral-700 dark:bg-neutral-900 dark:shadow-black/40">
        <button type="button" data-note-open data-note="{{ $incident->author ?? __('app.incidents.none') }}" data-note-title="{{ __('app.incidents.by') }}"
                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/>
            </svg>
            {{ __('app.incidents.by') }}
        </button>

        <button type="button" data-note-open data-note="{{ $incident->reason }}" data-note-title="{{ __('app.incidents.reason') }}"
                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
            </svg>
            {{ __('app.incidents.view_reason') }}
        </button>

        @if ($incident->isPending())
            <div class="my-1 border-t border-neutral-100 dark:border-neutral-800"></div>
            <form method="POST" action="{{ route('panel.incidents.approve', $incident) }}"
                  data-confirm="{{ __('app.incidents.confirm_approve') }}" data-confirm-ok="{{ __('app.incidents.approve') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-green-600 transition hover:bg-green-50 hover:text-green-700 dark:text-green-400 dark:hover:bg-green-500/10">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                    </svg>
                    {{ __('app.incidents.approve') }}
                </button>
            </form>
            <form method="POST" action="{{ route('panel.incidents.reject', $incident) }}"
                  data-confirm="{{ __('app.incidents.confirm_reject') }}" data-confirm-variant="danger" data-confirm-ok="{{ __('app.incidents.reject') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-red-600 transition hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                    </svg>
                    {{ __('app.incidents.reject') }}
                </button>
            </form>
        @endif
    </div>
</div>
