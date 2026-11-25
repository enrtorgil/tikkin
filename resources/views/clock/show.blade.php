@extends('layouts.worker')

@section('title', __('app.clock.title').' · '.__('app.brand'))

@use('App\Support\Duration')
@use('App\Support\HoursBalance')

@section('content')
    <header class="mb-6">
        <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ now()->translatedFormat('l, j F') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.clock.greeting', ['name' => $user->name]) }}</h1>
    </header>

    <div class="lg:grid lg:grid-cols-5 lg:gap-8">
        <div class="lg:col-span-3">
            <section class="rounded-xl border p-5 {{ $openEntry
                ? 'border-brand-200 bg-brand-50/70 dark:border-brand-500/20 dark:bg-brand-500/10'
                : ($onBreak
                    ? 'border-amber-200 bg-amber-50/70 dark:border-amber-500/20 dark:bg-amber-500/10'
                    : 'border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900') }}">
                @if ($openEntry)
                    <div class="flex items-center gap-3">
                        <span class="relative flex h-3 w-3">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-500 opacity-60"></span>
                            <span class="relative inline-flex h-3 w-3 rounded-full bg-brand-600 dark:bg-brand-400"></span>
                        </span>
                        <p class="font-semibold text-brand-700 dark:text-brand-300">{{ __('app.clock.clocked_in') }}</p>
                    </div>
                    <p class="mt-3 text-sm text-neutral-600 dark:text-neutral-400">
                        {{ __('app.clock.shift_started_at', ['time' => $sessionStart->format('H:i')]) }}
                    </p>
                    <p class="mt-1 font-mono text-5xl font-bold tabular-nums tracking-tight text-neutral-900 dark:text-white"
                       id="elapsed" data-start="{{ $openEntry->clock_in->timestamp }}" data-base="{{ $sessionWorkedSeconds }}">–:––:––</p>
                @elseif ($onBreak)
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-3 w-3 rounded-full bg-amber-500"></span>
                        <p class="font-semibold text-amber-700 dark:text-amber-300">{{ __('app.clock.on_break') }}</p>
                    </div>
                    <p class="mt-3 text-sm text-neutral-600 dark:text-neutral-400">
                        {{ __('app.clock.on_break_since', ['time' => $breakSince->format('H:i')]) }}
                    </p>
                    {{-- Tiempo ya trabajado en la jornada (congelado durante la pausa) --}}
                    @php($pw = $pausedWorkedSeconds)
                    <p class="mt-1 font-mono text-5xl font-bold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ sprintf('%d:%02d:%02d', intdiv($pw, 3600), intdiv($pw % 3600, 60), $pw % 60) }}</p>
                    <p class="mt-1 text-xs uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.clock.worked_so_far') }}</p>
                @else
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-3 w-3 rounded-full bg-neutral-300 dark:bg-neutral-700"></span>
                        <p class="font-semibold text-neutral-500 dark:text-neutral-400">{{ __('app.clock.not_clocked_in') }}</p>
                    </div>
                    <p class="mt-3 text-sm text-neutral-500">{{ __('app.clock.no_open_shift') }}</p>
                @endif
            </section>

            <section class="mt-6 space-y-3">
                @if (! $clockingEnabled)
                    <div class="rounded-xl border border-neutral-200 bg-white px-4 py-6 text-center text-sm text-neutral-500 dark:border-neutral-800 dark:bg-neutral-900">
                        {{ __('app.clock.disabled') }}
                    </div>
                @elseif ($openEntry)
                    <form method="POST" action="{{ route('clock.toggle') }}" data-clock-form data-confirm data-confirm-variant="danger"
                          data-confirm-title="{{ __('app.clock.end_shift') }}" data-confirm-ok="{{ __('app.clock.end_shift') }}">
                        @csrf
                        @if ($geolocationEnabled)
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                        @endif
                        <input type="hidden" name="action" value="finish">
                        <button type="submit"
                                class="w-full rounded-xl bg-red-600 px-4 py-5 text-lg font-black tracking-wide text-white shadow-sm transition hover:bg-red-500 active:scale-[0.99]">
                            {{ __('app.clock.end_shift') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('clock.toggle') }}" data-clock-form>
                        @csrf
                        @if ($geolocationEnabled)
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                        @endif
                        <input type="hidden" name="action" value="pause">
                        <button type="submit"
                                class="w-full rounded-xl border border-amber-300 bg-amber-50 px-4 py-3.5 text-base font-bold tracking-wide text-amber-700 transition hover:bg-amber-100 active:scale-[0.99] dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                            {{ __('app.clock.pause') }}
                        </button>
                    </form>
                @elseif ($onBreak)
                    <form method="POST" action="{{ route('clock.toggle') }}" data-clock-form>
                        @csrf
                        @if ($geolocationEnabled)
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                        @endif
                        <input type="hidden" name="action" value="start">
                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 px-4 py-5 text-lg font-black tracking-wide text-white shadow-sm transition hover:bg-brand-500 active:scale-[0.99]">
                            {{ __('app.clock.resume') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('clock.toggle') }}" data-clock-form data-confirm data-confirm-variant="danger"
                          data-confirm-title="{{ __('app.clock.end_day') }}" data-confirm-ok="{{ __('app.clock.end_day') }}">
                        @csrf
                        @if ($geolocationEnabled)
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                        @endif
                        <input type="hidden" name="action" value="finish">
                        <button type="submit"
                                class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-3.5 text-base font-bold tracking-wide text-neutral-700 transition hover:bg-neutral-50 active:scale-[0.99] dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                            {{ __('app.clock.end_day') }}
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('clock.toggle') }}" data-clock-form>
                        @csrf
                        @if ($geolocationEnabled)
                            <input type="hidden" name="latitude">
                            <input type="hidden" name="longitude">
                        @endif
                        <input type="hidden" name="action" value="start">
                        <button type="submit"
                                class="w-full rounded-xl bg-brand-600 px-4 py-5 text-lg font-black tracking-wide text-white shadow-sm transition hover:bg-brand-500 active:scale-[0.99]">
                            {{ __('app.clock.start_shift') }}
                        </button>
                    </form>
                @endif
            </section>

            <section class="mt-6 grid grid-cols-2 gap-3">
                <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.clock.today') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ Duration::format($todaySeconds) }}</p>
                </div>
                <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.clock.period_'.$period) }}</p>
                    <p class="mt-1.5 text-2xl font-bold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ Duration::format($periodSeconds) }}</p>
                    @if ($periodExpectedHours !== null)
                        <p class="mt-0.5 whitespace-nowrap text-sm font-medium text-neutral-500 dark:text-neutral-400">
                            {{ __('app.clock.of_hours', ['hours' => fmod($periodExpectedHours, 1) == 0 ? number_format($periodExpectedHours, 0) : number_format($periodExpectedHours, 1)]) }}
                        </p>
                    @endif
                </div>
            </section>

            @if ($hoursBalanceTotal !== null)
                <section class="mt-3 flex items-center justify-between rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.balance.my_balance') }}</p>
                    <p class="text-lg font-bold tabular-nums {{ $hoursBalanceTotal >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ HoursBalance::format($hoursBalanceTotal) }}</p>
                </section>
            @endif
        </div>

        <section class="mt-8 lg:col-span-2 lg:mt-0">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.clock.last_entries') }}</h2>
                <a href="{{ route('clock.history') }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 transition hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                    {{ __('app.clock.view_history') }}
                    @include('partials.arrow', ['dir' => 'right'])
                </a>
            </div>

            <div class="space-y-2">
                @forelse ($lastEntries as $entry)
                    <div class="flex items-center gap-3 rounded-xl border border-neutral-200 bg-white px-4 py-3 dark:border-neutral-800 dark:bg-neutral-900">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                            <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                            </svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-neutral-900 dark:text-white">{{ $entry->clock_in->translatedFormat('D j M') }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                {{ $entry->clock_in->format('H:i') }} → {{ $entry->clock_out->format('H:i') }}
                            </p>
                        </div>
                        <p class="font-mono text-sm font-semibold tabular-nums text-neutral-600 dark:text-neutral-300">
                            {{ Duration::format($entry->durationInSeconds()) }}
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.clock.no_entries_yet') }}</p>
                @endforelse
            </div>

            @php($tile = 'flex w-full items-center gap-3 rounded-xl border border-neutral-200 bg-white px-4 py-3 text-left transition hover:border-brand-300 hover:bg-brand-50/50 dark:border-neutral-800 dark:bg-neutral-900 dark:hover:border-brand-500/40 dark:hover:bg-brand-500/5')
            @php($tileIcon = 'grid size-9 shrink-0 place-items-center rounded-full bg-neutral-100 text-neutral-600 dark:bg-white/5 dark:text-neutral-300')
            <div class="mt-5 grid gap-2 border-t border-neutral-200 pt-5 dark:border-neutral-800">
                <a href="{{ route('clock.incidents') }}" class="{{ $tile }}">
                    <span class="{{ $tileIcon }}">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-neutral-900 dark:text-white">{{ __('app.clock.incidents_title') }}</span>
                        <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.clock.incidents_hint') }}</span>
                    </span>
                </a>

                <button type="button" data-calendar-open class="{{ $tile }}">
                    <span class="{{ $tileIcon }}">
                        <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium text-neutral-900 dark:text-white">{{ __('app.clock.calendar_title') }}</span>
                        <span class="block truncate text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.clock.calendar_hint') }}</span>
                    </span>
                </button>
            </div>
        </section>

        <dialog data-calendar-modal
                class="m-auto w-[calc(100%_-_2rem)] max-w-sm rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
            <form method="GET" action="{{ route('clock.calendar') }}" target="_blank" class="p-5">
                <h2 class="text-base font-semibold">{{ __('app.clock.calendar_title') }}</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.clock.calendar_modal_hint') }}</p>

                <label for="calendar-year" class="mt-4 mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">
                    {{ __('app.absences.year') }}
                </label>
                <select id="calendar-year" name="year" data-searchable
                        class="block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand-500/60 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700">
                    @foreach (range(now()->year, now()->year - 4) as $year)
                        <option value="{{ $year }}" @selected($year === now()->year)>{{ $year }}</option>
                    @endforeach
                </select>

                <div class="mt-5 flex gap-2">
                    <button type="button" data-calendar-close
                            class="flex-1 rounded-md px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                        {{ __('app.common.cancel') }}
                    </button>
                    <button type="submit"
                            class="flex-1 rounded-md bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                        {{ __('app.absences.calendar_export') }}
                    </button>
                </div>
            </form>
        </dialog>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const modal = document.querySelector('[data-calendar-modal]');
            if (! modal) return;

            document.querySelector('[data-calendar-open]').addEventListener('click', () => modal.showModal());
            modal.querySelector('[data-calendar-close]').addEventListener('click', () => modal.close());
            modal.querySelector('form').addEventListener('submit', () => modal.close());
        })();

        // Contador en vivo: tiempo trabajado de la sesión (segmentos previos + actual).
        // Al reanudar tras una pausa continúa desde lo ya trabajado, no reinicia.
        const elapsed = document.getElementById('elapsed');
        if (elapsed) {
            const start = parseInt(elapsed.dataset.start, 10) * 1000;
            const base = parseInt(elapsed.dataset.base, 10) || 0;
            const pad = n => String(n).padStart(2, '0');
            const tick = () => {
                const s = base + Math.max(0, Math.floor((Date.now() - start) / 1000));
                elapsed.textContent = `${pad(Math.floor(s / 3600))}:${pad(Math.floor(s / 60) % 60)}:${pad(s % 60)}`;
            };
            tick();
            setInterval(tick, 1000);
        }
    </script>

    @if ($clockingEnabled && $geolocationEnabled)
        {{-- Captura de ubicación no bloqueante: nunca impide fichar --}}
        <script>
            (function () {
                const forms = document.querySelectorAll('[data-clock-form]');
                if (! forms.length || ! navigator.geolocation) return;

                // Warm-up: pedir permiso al cargar para que el fichaje sea instantáneo
                navigator.geolocation.getCurrentPosition(() => {}, () => {}, {
                    enableHighAccuracy: false,
                    timeout: 15000,
                    maximumAge: 300000,
                });

                forms.forEach(form => form.addEventListener('submit', function (event) {
                    if (form.dataset.located === '1') return;

                    // El modal de confirmación va primero: al aceptar se reenvía el
                    // formulario y se vuelve a entrar aquí, ya con `confirmed`.
                    if (form.dataset.confirm !== undefined && form.dataset.confirmed !== '1') return;

                    event.preventDefault();
                    form.querySelectorAll('button[type=submit]').forEach(b => b.disabled = true);

                    const submit = () => { form.dataset.located = '1'; form.submit(); };

                    navigator.geolocation.getCurrentPosition(position => {
                        form.querySelector('[name=latitude]').value = position.coords.latitude.toFixed(7);
                        form.querySelector('[name=longitude]').value = position.coords.longitude.toFixed(7);
                        submit();
                    }, submit, {
                        enableHighAccuracy: false,
                        timeout: 5000,
                        maximumAge: 300000,
                    });
                }));
            })();
        </script>
    @endif
@endpush
