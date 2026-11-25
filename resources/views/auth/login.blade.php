<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('app.auth.title') }} - {{ config('app.name') }}</title>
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

@php
    // Tab forzado por errores/old input de un formulario concreto o por query param;
    // si no hay nada, el cliente recupera el último tab usado (localStorage)
    $forcedTab = match (true) {
        $errors->has('email') || old('email') => 'admin',
        $errors->has('nif') || $errors->has('pin') || old('nif') => 'worker',
        in_array(request('tab'), ['admin', 'worker'], true) => request('tab'),
        default => null,
    };
    $input = 'block w-full rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 text-base text-neutral-900 placeholder:text-neutral-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/25 sm:text-sm dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-neutral-500 dark:focus:border-brand-400/60';
    $label = 'mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300';
    $submit = 'w-full rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900';

    // Imagen del login: se usa la primera que exista en public/img (login.svg/webp/jpg/png)
    $loginImage = collect(['img/login.svg', 'img/login.webp', 'img/login.jpg', 'img/login.png'])
        ->first(fn ($path) => file_exists(public_path($path)));
@endphp

<body class="min-h-screen bg-brand-100 text-neutral-800 antialiased dark:bg-neutral-950 dark:text-neutral-100">

{{-- Fondo dividido solo en escritorio; en móvil se ve el body --}}
<div class="fixed inset-0 hidden lg:block" aria-hidden="true">
    <div class="absolute inset-y-0 left-0 w-1/2 bg-brand-100 dark:bg-neutral-950"></div>
    <div class="absolute inset-y-0 right-0 w-1/2 bg-brand-500 dark:bg-brand-950"></div>
</div>

<div class="relative flex min-h-screen items-center justify-center p-4 sm:p-6 lg:p-10">
    <div class="w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl shadow-brand-950/30 ring-1 ring-black/5 dark:bg-neutral-900 dark:ring-white/10">

        <div class="flex items-center justify-between gap-3 border-b border-neutral-100 px-4 py-4 dark:border-white/5 sm:px-8">
            @include('partials.logo', ['tagline' => true])
            <div class="flex items-center gap-2">
                @include('partials.theme-toggle')
                @include('partials.lang-dropdown')
            </div>
        </div>

        <div class="grid lg:grid-cols-2">
            <div class="hidden flex-col justify-center gap-8 bg-brand-50 px-10 py-14 dark:bg-brand-950/30 lg:flex">
                <h1 class="text-3xl font-bold leading-tight tracking-tight text-neutral-900 dark:text-white xl:text-4xl">
                    {{ __('app.auth.tagline') }}<br>
                    <span class="text-brand-600 dark:text-brand-400">{{ __('app.auth.tagline_accent') }}</span>
                </h1>

                @if ($loginImage)
                    <img src="{{ asset($loginImage) }}" alt="" class="mx-auto max-h-72 w-auto">
                @else
                    <svg viewBox="0 0 460 250" fill="none" class="w-full max-w-md self-center" aria-hidden="true">
                        <rect x="30" y="214" width="400" height="7" rx="3.5" fill="var(--color-brand-200)"/>
                        <path d="M93 190 v-26" stroke="var(--color-brand-500)" stroke-width="3" stroke-linecap="round"/>
                        <path d="M93 172 c0-11-9-17-20-17 0 13 9 17 20 17Z" fill="var(--color-brand-300)"/>
                        <path d="M93 162 c0-11 9-17 20-17 0 13-9 17-20 17Z" fill="var(--color-brand-400)"/>
                        <path d="M79 190 h28 l-4 24 h-20 Z" fill="var(--color-brand-200)"/>
                        <rect x="130" y="64" width="220" height="150" rx="14" fill="var(--color-brand-950)"/>
                        <circle cx="240" cy="70" r="2.5" fill="var(--color-brand-900)"/>
                        <rect x="140" y="76" width="200" height="128" rx="8" fill="#ffffff"/>
                        <circle cx="185" cy="112" r="21" fill="var(--color-brand-100)"/>
                        <circle cx="185" cy="106" r="8" fill="var(--color-brand-500)"/>
                        <path d="M170 124 a15 11 0 0 1 30 0" fill="var(--color-brand-500)"/>
                        <rect x="161" y="143" width="48" height="7" rx="3.5" fill="var(--color-brand-200)"/>
                        <rect x="168" y="156" width="34" height="7" rx="3.5" fill="var(--color-brand-100)"/>
                        <g>
                            <rect x="220" y="88" width="108" height="23" rx="7" fill="var(--color-brand-50)"/>
                            <circle cx="233" cy="99.5" r="7" fill="var(--color-brand-600)"/>
                            <path d="M230 99.5 l2.2 2.2 4-4.4" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="246" y="96" width="64" height="7" rx="3.5" fill="var(--color-brand-200)"/>
                        </g>
                        <g>
                            <rect x="220" y="116" width="108" height="23" rx="7" fill="var(--color-brand-50)"/>
                            <circle cx="233" cy="127.5" r="7" fill="var(--color-brand-600)"/>
                            <path d="M230 127.5 l2.2 2.2 4-4.4" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="246" y="124" width="50" height="7" rx="3.5" fill="var(--color-brand-200)"/>
                        </g>
                        <g>
                            <rect x="220" y="144" width="108" height="23" rx="7" fill="var(--color-brand-50)"/>
                            <circle cx="233" cy="155.5" r="7" fill="none" stroke="var(--color-brand-300)" stroke-width="2"/>
                            <rect x="246" y="152" width="57" height="7" rx="3.5" fill="var(--color-brand-100)"/>
                        </g>
                        <rect x="220" y="175" width="108" height="18" rx="9" fill="var(--color-brand-600)"/>
                        <rect x="253" y="181" width="42" height="6" rx="3" fill="var(--color-brand-300)"/>
                        {{-- Taza: platillo, asa, cuerpo algo más ancho arriba, boca con el café
                             y vapor. El check repite el del favicon. --}}
                        <g>
                            <path d="M378 165 c-3.5-4 3.5-7 0-11 s3.5-7 0-11" stroke="var(--color-brand-300)" stroke-width="2.5" stroke-linecap="round" opacity=".7"/>
                            <path d="M387 163 c-3.5-4.5 3.5-7.5 0-12 s3.5-7.5 0-12" stroke="var(--color-brand-300)" stroke-width="2.5" stroke-linecap="round"/>
                            <path d="M396 165 c-3.5-4 3.5-7 0-11 s3.5-7 0-11" stroke="var(--color-brand-300)" stroke-width="2.5" stroke-linecap="round" opacity=".7"/>
                            <path d="M359 208.5 H415 Q415 214 408 214 H366 Q359 214 359 208.5 Z" fill="var(--color-brand-300)"/>
                            <path d="M403.5 183 h3.5 a7.5 7.5 0 0 1 0 15 h-4.5" stroke="var(--color-brand-500)" stroke-width="4.5" stroke-linejoin="round"/>
                            <path d="M369 176 H405 L402.4 200.5 C401.9 205.3 397.9 209 393 209 H381 C376.1 209 372.1 205.3 371.6 200.5 Z" fill="var(--color-brand-400)"/>
                            <path d="M375 182 l1.6 17" stroke="var(--color-brand-300)" stroke-width="3" stroke-linecap="round"/>
                            <ellipse cx="387" cy="176" rx="18" ry="3.5" fill="var(--color-brand-500)"/>
                            <ellipse cx="387" cy="176.4" rx="15" ry="2.3" fill="var(--color-brand-900)"/>
                            <path d="M382.5 193 l3 3 6-6.2" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>
                    </svg>
                @endif

                <ul class="space-y-2.5 text-sm text-neutral-600 dark:text-neutral-400">
                    <li class="flex items-center gap-2.5">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        {{ __('app.auth.bullet_clock') }}
                    </li>
                    <li class="flex items-center gap-2.5">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="size-5 shrink-0 text-brand-600 dark:text-brand-400" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                        </svg>
                        {{ __('app.auth.bullet_reports') }}
                    </li>
                </ul>
            </div>

            {{-- Los errores salen como toast arriba a la derecha --}}
            <div class="flex flex-col px-5 py-8 sm:px-10 sm:py-10">
                <div class="inline-flex self-start rounded-full border border-neutral-200 bg-neutral-50 p-1 dark:border-white/10 dark:bg-white/5" role="tablist">
                    <button type="button" data-tab="worker" role="tab"
                            class="rounded-full px-5 py-1.5 text-sm font-semibold transition-colors duration-200">
                        {{ __('app.auth.worker_tab') }}
                    </button>
                    <button type="button" data-tab="admin" role="tab"
                            class="rounded-full px-5 py-1.5 text-sm font-semibold transition-colors duration-200">
                        {{ __('app.auth.admin_tab') }}
                    </button>
                </div>

                <h2 class="mt-6 text-xl font-semibold text-neutral-900 dark:text-white" data-tab-hint
                    data-hint-worker="{{ __('app.auth.worker_hint') }}"
                    data-hint-admin="{{ __('app.auth.admin_hint') }}"></h2>

                {{-- Paneles con altura fija (la del más alto) para que cambiar de tab no mueva la card --}}
                <div id="panel-container" class="relative -m-1 mt-4 overflow-hidden transition-[height] duration-300 ease-out">
                    <div data-panel="worker" class="absolute inset-x-0 top-0 flex flex-col p-1 transition-all duration-300 ease-out">
                        <form method="POST" action="{{ route('worker.login.attempt') }}" class="flex grow flex-col gap-4">
                            @csrf
                            <div>
                                <label for="nif" class="{{ $label }}">{{ __('app.auth.nif') }}</label>
                                <input id="nif" name="nif" type="text" value="{{ old('nif') }}"
                                       autocomplete="username" autocapitalize="characters" spellcheck="false"
                                       maxlength="20" placeholder="12345678A" class="{{ $input }}">
                            </div>
                            <div>
                                <label for="pin" class="{{ $label }}">{{ __('app.auth.pin') }}</label>
                                <div class="relative">
                                    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*"
                                           maxlength="4" autocomplete="current-password" placeholder="••••"
                                           class="{{ $input }} pr-11">
                                    @include('partials.eye-toggle', ['label' => __('app.auth.show_pin')])
                                </div>
                                <p class="mt-1.5 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.auth.pin_help') }}</p>
                            </div>

                            {{-- Espaciador flexible: ancla el botón al fondo del panel --}}
                            <div class="mt-auto" aria-hidden="true"></div>

                            <button type="submit" class="{{ $submit }}">
                                {{ __('app.auth.enter') }}
                            </button>
                        </form>
                    </div>

                    <div data-panel="admin" class="absolute inset-x-0 top-0 flex flex-col p-1 transition-all duration-300 ease-out">
                        <form method="POST" action="{{ route('login.attempt') }}" class="flex grow flex-col gap-4">
                            @csrf
                            <div>
                                <label for="email" class="{{ $label }}">{{ __('app.auth.email') }}</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}"
                                       autocomplete="email" inputmode="email" placeholder="{{ __('app.auth.email_placeholder') }}" class="{{ $input }}">
                            </div>
                            <div>
                                <label for="password" class="{{ $label }}">{{ __('app.auth.password') }}</label>
                                <div class="relative">
                                    <input id="password" name="password" type="password" autocomplete="current-password"
                                           placeholder="••••••••" class="{{ $input }} pr-11">
                                    @include('partials.eye-toggle', ['label' => __('app.auth.show_password')])
                                </div>
                            </div>

                            {{-- Toggle switch (solo CSS) --}}
                            <label class="mt-1 flex cursor-pointer select-none items-center gap-3">
                                <input type="checkbox" name="remember" class="peer sr-only">
                                <span class="relative h-5 w-9 shrink-0 rounded-full bg-neutral-300 transition-colors duration-200
                                             after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition-transform after:duration-200
                                             peer-checked:bg-brand-600 peer-checked:after:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/50 peer-focus-visible:ring-offset-2
                                             dark:bg-neutral-700 dark:peer-checked:bg-brand-500 dark:peer-focus-visible:ring-offset-neutral-900"></span>
                                <span class="text-sm text-neutral-600 dark:text-neutral-400">{{ __('app.auth.remember') }}</span>
                            </label>

                            {{-- Espaciador flexible: ancla el botón al fondo del panel --}}
                            <div class="mt-auto" aria-hidden="true"></div>

                            <button type="submit" class="{{ $submit }}">
                                {{ __('app.auth.enter') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('panel-container');
        const tabs = document.querySelectorAll('[data-tab]');
        const panels = document.querySelectorAll('[data-panel]');
        const hint = document.querySelector('[data-tab-hint]');

        // Altura fija: la del panel más alto, para que cambiar de tab no mueva la card.
        // Todos los paneles se estiran a esa altura y el mt-auto ancla el botón al fondo.
        function syncHeight() {
            panels.forEach(panel => panel.style.minHeight = '');
            const max = Math.max(...[...panels].map(panel => panel.offsetHeight));
            container.style.height = max + 'px';
            panels.forEach(panel => panel.style.minHeight = max + 'px');
        }

        function activate(name, persist = true, animate = true) {
            // En la carga inicial el estado se aplica en seco, sin transición
            // (evita ver el otro panel desvaneciéndose durante ~300 ms)
            if (!animate) {
                container.style.transition = 'none';
                panels.forEach(panel => panel.style.transition = 'none');
                tabs.forEach(tab => tab.style.transition = 'none');
            }

            if (persist) {
                localStorage.setItem('login-tab', name);

                // Sin esto, un ?tab=... heredado en la URL ganaría al recargar
                const url = new URL(location);
                if (url.searchParams.has('tab')) {
                    url.searchParams.delete('tab');
                    history.replaceState(null, '', url);
                }
            }

            tabs.forEach(tab => {
                const active = tab.dataset.tab === name;
                // La pestaña activa va en el color de la paleta, igual que el botón de entrar
                tab.classList.toggle('bg-brand-600', active);
                tab.classList.toggle('text-white', active);
                tab.classList.toggle('shadow-sm', active);
                tab.classList.toggle('text-neutral-500', !active);
                tab.classList.toggle('hover:text-neutral-800', !active);
                tab.classList.toggle('dark:hover:text-neutral-200', !active);
                tab.setAttribute('aria-selected', active);
            });

            panels.forEach(panel => {
                const active = panel.dataset.panel === name;
                const direction = panel.dataset.panel === 'worker' ? '-translate-x-6' : 'translate-x-6';
                panel.classList.toggle('opacity-0', !active);
                panel.classList.toggle(direction, !active);
                panel.classList.toggle('pointer-events-none', !active);
                panel.classList.toggle('invisible', !active);
            });

            hint.textContent = hint.dataset['hint' + (name === 'admin' ? 'Admin' : 'Worker')];
            syncHeight();

            if (!animate) {
                void container.offsetHeight; // aplica el estado antes de reactivar transiciones
                container.style.transition = '';
                panels.forEach(panel => panel.style.transition = '');
                tabs.forEach(tab => tab.style.transition = '');
            }
        }

        tabs.forEach(tab => tab.addEventListener('click', () => activate(tab.dataset.tab)));
        window.addEventListener('resize', syncHeight);

        // Tab inicial: forzado por el servidor (errores/query) o el último usado
        const forced = @json($forcedTab);
        const stored = localStorage.getItem('login-tab');
        activate(forced ?? (['worker', 'admin'].includes(stored) ? stored : 'worker'), false, false);

        // Recalcular cuando carguen las fuentes (cambia la altura del texto)
        if (document.fonts?.ready) document.fonts.ready.then(syncHeight);
    })();
</script>

@include('partials.toast')
</body>
</html>
