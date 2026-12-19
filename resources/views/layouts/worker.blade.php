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
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @include('partials.assets')
</head>
<body class="min-h-screen bg-neutral-100 text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">

@include('partials.demo-banner')
@include('partials.impersonation-banner')

<main class="mx-auto flex min-h-dvh w-full max-w-md flex-col px-5 py-5 lg:max-w-4xl">
    <div class="mb-6 flex items-center justify-between gap-3">
        <a href="{{ route('clock.show') }}" class="focus:outline-none">
            @include('partials.logo')
        </a>
        <div class="flex items-center gap-1">
            @include('partials.theme-toggle')
            @include('partials.lang-dropdown')

            {{-- Cerrar sesión: arriba a la derecha, separado del botón de fichar --}}
            <button type="button" data-logout-open aria-label="{{ __('app.nav.logout') }}" title="{{ __('app.nav.logout') }}"
                    class="ml-1 flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-sm font-medium text-neutral-500 ring-1 ring-neutral-300 transition hover:bg-red-50 hover:text-red-600 hover:ring-red-300 dark:text-neutral-400 dark:ring-neutral-700 dark:hover:bg-red-500/10 dark:hover:text-red-400 dark:hover:ring-red-500/40">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                </svg>
                <span class="hidden sm:inline">{{ __('app.nav.logout') }}</span>
            </button>
        </div>
    </div>

    @yield('content')
</main>

@include('partials.logout-confirm')
@include('partials.confirm-modal')
@include('partials.toast')

@stack('scripts')
</body>
</html>
