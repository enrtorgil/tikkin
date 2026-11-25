@php($payload = [
    'id' => $entry->id,
    'worker' => $entry->worker ?? $entry->user->name,
    'clock_in' => $entry->clock_in->format('Y-m-d\TH:i'),
    'clock_out' => $entry->clock_out?->format('Y-m-d\TH:i'),
    'summary' => $entry->clock_in->format('d/m/Y H:i').' → '.($entry->clock_out?->format('H:i') ?? '…'),
])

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
        <button type="button" data-edit-entry="{{ json_encode($payload) }}"
                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125"/>
            </svg>
            {{ __('app.users.edit') }}
        </button>
        <button type="button" data-delete-entry="{{ json_encode($payload) }}"
                class="flex w-full items-center gap-2.5 px-4 py-2.5 text-sm text-red-600 transition hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-500/10">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
            </svg>
            {{ __('app.entries.delete') }}
        </button>
    </div>
</div>
