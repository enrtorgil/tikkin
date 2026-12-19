{{-- Assets servidos directos desde public/ (sin build). Fuente por CDN de bunny. --}}
@if (\App\Support\Demo::enabled())
    <meta name="robots" content="noindex, nofollow">
@endif
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
<link rel="stylesheet" href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}">
<style>
    {!! \App\Support\BrandPalette::css() !!}
</style>
@unless ($cssOnly ?? false)
    <script defer src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
@endunless
