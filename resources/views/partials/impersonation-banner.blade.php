{{--
    Aviso permanente mientras un superadmin ve la app como otro usuario. Va arriba del
    todo y en ámbar: si no se nota, es cuestión de tiempo que alguien crea estar en su
    propia cuenta y fiche o corrija sin querer. Se incluye en los dos layouts.
--}}
@if (\App\Support\Impersonation::active())
    @php($impersonator = \App\Support\Impersonation::impersonator())
    <div
        class="sticky top-0 z-50 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-amber-400 px-4 py-2 text-center text-sm font-medium text-amber-950">
        <span class="flex items-center gap-2">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243" />
            </svg>
            {{ __('app.impersonation.banner', ['name' => auth()->user()->name]) }}
        </span>
        <span class="hidden text-xs font-normal text-amber-950/75 sm:inline">
            {{ __('app.impersonation.acts_as', ['name' => auth()->user()->name]) }}
        </span>
        <form method="POST" action="{{ route('impersonate.stop') }}">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="rounded-md bg-amber-950/15 px-2.5 py-1 text-xs font-semibold underline-offset-2 transition hover:bg-amber-950/25">
                {{ __('app.impersonation.back_to', ['name' => $impersonator?->name ?? __('app.impersonation.my_account')]) }}
            </button>
        </form>
    </div>
@endif
