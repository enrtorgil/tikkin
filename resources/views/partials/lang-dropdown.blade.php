@php($languages = \App\Http\Middleware\SetLocale::LANGUAGES)

<div class="relative" data-dropdown>
    <button type="button" data-dropdown-trigger aria-label="{{ __('app.common.language') }}"
            class="flex items-center gap-1.5 rounded-md px-2 py-2 hover:bg-neutral-100 dark:hover:bg-neutral-900">
        @include('partials.flags.'.app()->getLocale(), ['class' => 'h-3.5 w-5'])
        <svg class="h-3 w-3 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/>
        </svg>
    </button>

    <div data-dropdown-menu
         class="absolute right-0 z-50 mt-1.5 hidden max-h-80 w-44 overflow-y-auto rounded-md border border-neutral-200 bg-white shadow-lg dark:border-neutral-800 dark:bg-neutral-900">
        @foreach ($languages as $locale => $name)
            <a href="{{ route('locale.switch', $locale) }}"
               class="flex items-center gap-3 px-3.5 py-2.5 text-sm hover:bg-neutral-100 dark:hover:bg-neutral-800 {{ ! $loop->last ? 'border-b border-neutral-100 dark:border-neutral-800' : '' }} {{ app()->getLocale() === $locale ? 'font-semibold text-neutral-900 dark:text-white' : 'text-neutral-600 dark:text-neutral-300' }}">
                @include('partials.flags.'.$locale, ['class' => 'h-3.5 w-5'])
                <span class="flex-1">{{ $name }}</span>
                @if (app()->getLocale() === $locale)
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                    </svg>
                @endif
            </a>
        @endforeach
    </div>
</div>
