{{-- compact: sin el subtítulo, y el nombre de la empresa (si lo hay) sustituye al wordmark. --}}
{{-- El wordmark es parte del logo: «Tikk» en el color del texto e «in» en el de la marca. --}}
<span class="inline-flex min-w-0 items-center gap-2.5">
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 shadow-lg shadow-brand-950/30">
        <svg viewBox="0 0 64 64" class="size-9 text-white" aria-hidden="true">
            <path d="{{ \App\Support\BrandPalette::markPath() }}" fill="currentColor"/>
        </svg>
    </span>
    <span class="truncate text-lg font-semibold tracking-tight text-neutral-900 dark:text-white">
        @php($company = ($compact ?? false) ? \App\Models\Setting::get('company_name') : null)
        @if ($company)
            {{ $company }}
        @else
            Tikk<span class="text-brand-600 dark:text-brand-400">in</span>@unless ($compact ?? false)<span class="ml-1.5 hidden font-normal text-neutral-500 dark:text-neutral-400 sm:inline">{{ __('app.auth.brand_suffix') }}</span>@endunless
        @endif
    </span>
</span>
