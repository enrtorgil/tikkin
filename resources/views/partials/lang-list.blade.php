{{-- Idiomas dentro del menú móvil. Con 10 idiomas la lista abierta se comía media
     pantalla del cajón, así que se muestra solo el activo y se despliega al pulsar.
     Abre hacia arriba, como el menú de usuario, porque está pegado al pie. --}}
@php($languages = \App\Http\Middleware\SetLocale::LANGUAGES)

<div class="relative border-t border-neutral-200 dark:border-neutral-800" data-dropdown>
    <div data-dropdown-menu
         class="absolute bottom-full left-0 z-10 hidden max-h-80 w-full overflow-y-auto border-t border-neutral-200 bg-white shadow-xl shadow-neutral-950/10 dark:border-neutral-800 dark:bg-neutral-900 dark:shadow-black/50">
        @foreach ($languages as $locale => $name)
            <a href="{{ route('locale.switch', $locale) }}"
               class="flex items-center gap-3 px-5 py-3 text-sm {{ ! $loop->last ? 'border-b border-neutral-100 dark:border-neutral-800/60' : '' }} {{ app()->getLocale() === $locale ? 'font-semibold text-neutral-900 dark:text-white' : 'text-neutral-600 hover:bg-neutral-50 dark:text-neutral-400 dark:hover:bg-neutral-900' }}">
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

    <button type="button" data-dropdown-trigger aria-label="{{ __('app.common.language') }}"
            class="flex w-full items-center gap-3 px-5 py-3 text-sm text-neutral-600 hover:bg-neutral-50 dark:text-neutral-400 dark:hover:bg-neutral-900">
        @include('partials.flags.'.app()->getLocale(), ['class' => 'h-3.5 w-5'])
        <span class="flex-1 text-left font-medium text-neutral-900 dark:text-white">{{ $languages[app()->getLocale()] }}</span>
        <svg class="h-3 w-3 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5"/>
        </svg>
    </button>
</div>
