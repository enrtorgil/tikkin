{{-- Confirmación de cierre de sesión: los disparadores usan [data-logout-open] --}}
<dialog id="logout-dialog"
        class="m-auto w-[calc(100%_-_2rem)] max-w-sm rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
    <div class="p-5">
        <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.auth.logout_confirm_title') }}</h2>
        <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.auth.logout_confirm_body') }}</p>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-logout-cancel
                    class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                {{ __('app.common.cancel') }}
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500">
                    {{ __('app.nav.logout') }}
                </button>
            </form>
        </div>
    </div>
</dialog>
