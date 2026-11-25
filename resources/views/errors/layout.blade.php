<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ \App\Support\BrandPalette::faviconDataUri() }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>
        if (localStorage.getItem('theme') === 'dark' || (!localStorage.getItem('theme') && matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>
    @include('partials.assets', ['cssOnly' => true])
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-100 px-5 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-200">
    <div class="text-center">
        <p class="text-7xl font-black tracking-tight text-neutral-300 dark:text-neutral-700">@yield('code')</p>
        <h1 class="mt-4 text-xl font-bold text-neutral-900 dark:text-white">@yield('title')</h1>
        <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">@yield('message')</p>
        <a href="{{ url('/') }}"
           class="mt-6 inline-block rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
            {{ __('app.errors.go_back') }}
        </a>
    </div>
</body>
</html>
