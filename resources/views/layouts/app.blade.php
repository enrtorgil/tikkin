<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') - @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ \App\Support\BrandPalette::faviconDataUri() }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>
        // Antes del primer render para evitar parpadeo de tema
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @include('partials.datatables')
    @include('partials.assets')
    @stack('head')
</head>

@php($navSections = auth()->user() ? \App\Support\Navigation::forUser(auth()->user()) : [])

@php($initials = collect(explode(' ', trim(auth()->user()->name ?? '')))
    ->filter()
    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
    ->take(2)
    ->implode(''))

<body class="min-h-screen bg-neutral-100 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-200">

@include('partials.impersonation-banner')

@auth
<div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/40 backdrop-blur-sm dark:bg-black/60 lg:hidden"></div>

<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-neutral-200 bg-white transition-transform duration-200 dark:border-white/5 dark:bg-neutral-950 lg:translate-x-0">

    <div class="flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ route('panel.dashboard') }}" class="focus:outline-none">
            @include('partials.logo')
        </a>
        <button type="button" data-sidebar-toggle aria-label="{{ __('app.nav.close_menu') }}"
                class="rounded-lg p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white lg:hidden">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="px-4 pb-2 pt-1">
            <label class="relative block">
                <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                </svg>
                <input type="search" data-nav-filter placeholder="{{ __('app.nav.search') }}"
                       class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-2 pl-9 pr-3 text-sm text-neutral-700 placeholder:text-neutral-400 focus:border-brand-400/60 focus:outline-none focus:ring-2 focus:ring-brand-500/25 dark:border-white/10 dark:bg-white/5 dark:text-neutral-200 dark:placeholder:text-neutral-500">
            </label>
        </div>

        <nav data-nav data-save-url="{{ route('panel.nav-order.update') }}" data-reset-url="{{ route('panel.nav-order.destroy') }}"
             data-saved-text="{{ __('app.nav.reorder_saved') }}" data-error-text="{{ __('app.nav.reorder_failed') }}"
             class="flex-1 space-y-6 overflow-y-auto px-4 py-4">
            @foreach ($navSections as $section)
                <div data-nav-section="{{ $section['key'] }}">
                    <p class="px-2 pb-2 text-[11px] font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ $section['label'] }}</p>
                    @foreach ($section['items'] as $item)
                        <a href="{{ route($item['route']) }}" data-nav-item="{{ $item['key'] }}" data-nav-name="{{ Str::lower($item['label'].' '.$section['label']) }}"
                           class="nav-row flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition {{ request()->routeIs($item['match'])
                                ? 'bg-brand-500/10 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'
                                : 'text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white' }}">
                            <span class="nav-grip shrink-0 text-neutral-500 dark:text-neutral-400" aria-hidden="true">
                                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M9 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0ZM18 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 8a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z"/>
                                </svg>
                            </span>
                            <svg class="nav-icon size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                            </svg>
                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                            @if (($item['badge'] ?? null) === 'incidents' && $pendingIncidentsCount > 0)
                                <span class="nav-badge text-sm font-bold tabular-nums text-brand-600 dark:text-brand-400">{{ $pendingIncidentsCount }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            <div data-nav-editbar class="hidden rounded-lg bg-neutral-100 p-3 text-xs dark:bg-white/5">
                <p class="text-neutral-500 dark:text-neutral-400">{{ __('app.nav.reorder_hint') }}</p>
                <div class="mt-2 flex items-center gap-2">
                    <button type="button" data-nav-done
                            class="rounded-md bg-brand-600 px-3 py-1.5 font-semibold text-white transition hover:bg-brand-500">
                        {{ __('app.nav.reorder_done') }}
                    </button>
                    <button type="button" data-nav-reset
                            class="grow whitespace-nowrap rounded-md px-3 py-1.5 font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-white/5">
                        {{ __('app.nav.reorder_reset') }}
                    </button>
                </div>
            </div>
        </nav>
    @else
        <div class="flex-1"></div>
    @endif

    <div class="lg:hidden">
        @include('partials.lang-list')
    </div>

    <div class="border-t border-neutral-200 p-4 dark:border-white/5">
        <div class="relative" data-dropdown>
            <div data-dropdown-menu
                 class="absolute bottom-full left-0 z-10 mb-2 hidden w-full overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xl shadow-neutral-950/10 dark:border-white/10 dark:bg-neutral-900 dark:shadow-black/50">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('panel.profile.edit') }}"
                       class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        {{ __('app.profile.my_profile') }}
                    </a>
                @endif
                {{-- Suplantando no: el menú visible es del suplantado --}}
                @if (auth()->user()->isAdmin() && ! \App\Support\Impersonation::active())
                    <button type="button" data-nav-reorder
                            class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                        {{ __('app.nav.reorder') }}
                    </button>
                @endif
                @if (auth()->user()->isSuperadmin() && ! \App\Support\Impersonation::active())
                    <a href="{{ route('panel.impersonate.index') }}"
                       class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                        {{ __('app.impersonation.view_as') }}
                    </a>
                @endif
                <button type="button" data-logout-open
                        class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-300 dark:hover:bg-white/5 dark:hover:text-white">
                    <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                    </svg>
                    {{ __('app.nav.logout') }}
                </button>
            </div>

            <button type="button" data-dropdown-trigger
                    class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-neutral-100 dark:hover:bg-white/5">
                @include('partials.avatar', ['name' => auth()->user()->name, 'url' => auth()->user()->avatarUrl(), 'class' => 'size-9'])
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-neutral-900 dark:text-white">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ auth()->user()->email }}</span>
                </span>
                <svg class="size-4 shrink-0 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 15 3.75 3.75L15.75 15m-7.5-6L12 5.25 15.75 9"/>
                </svg>
            </button>
        </div>
    </div>
</aside>

<header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-3 border-b border-neutral-200 bg-white/90 px-4 backdrop-blur dark:border-white/5 dark:bg-neutral-950/90 lg:hidden">
    <div class="flex items-center gap-2">
        <button type="button" data-sidebar-toggle aria-label="{{ __('app.nav.menu') }}"
                class="rounded-lg p-1.5 text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
            </svg>
        </button>
        <a href="{{ route('panel.dashboard') }}" class="focus:outline-none">
            @include('partials.logo')
        </a>
    </div>
    @include('partials.theme-toggle')
</header>

<div class="lg:pl-72">
    {{-- Utilidades (escritorio; en móvil van en topbar y menú): a la izquierda la
         empresa que se gestiona, a la derecha tema e idioma. --}}
    <div class="mx-auto hidden max-w-[1720px] items-center justify-between gap-4 px-4 pt-4 sm:px-6 lg:flex lg:px-8">
        <p class="min-w-0 truncate text-sm font-medium text-neutral-500 dark:text-neutral-400">{{ \App\Models\Setting::get('company_name') }}</p>
        <div class="flex shrink-0 items-center gap-2">
            @include('partials.theme-toggle')
            @include('partials.lang-dropdown')
        </div>
    </div>

    <main class="mx-auto max-w-[1720px] px-4 py-6 sm:px-6 lg:px-8 lg:pt-3">
        @yield('content')
    </main>
</div>

@include('partials.logout-confirm')
@include('partials.confirm-modal')
@include('partials.toast')
@endauth

@stack('scripts')
</body>
</html>
