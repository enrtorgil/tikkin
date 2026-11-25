{{-- compact: sin "Control horario"; y el nombre de empresa sustituye a "Fichajes". --}}
<span class="inline-flex min-w-0 items-center gap-2.5">
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 shadow-lg shadow-brand-950/30">
        <svg viewBox="0 0 64 64" class="size-9 text-white" aria-hidden="true">
            <path d="M22 48 V21 a4 4 0 0 1 4 -4 H44 l-7 8 H30 v5 H41 l-7 8 H30 v10 Z" fill="currentColor"/>
        </svg>
    </span>
    <span class="truncate text-lg font-semibold tracking-tight text-neutral-900 dark:text-white">
        @if ($compact ?? false)
            {{ \App\Models\Setting::get('company_name') ?: __('app.brand') }}
        @else
            {{ __('app.brand') }}<span class="ml-1.5 hidden text-brand-600 dark:text-brand-400 sm:inline">{{ __('app.auth.brand_suffix') }}</span>
        @endif
    </span>
</span>
