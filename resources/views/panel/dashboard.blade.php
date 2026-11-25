@extends('layouts.app')

@use('App\Support\Duration')

@section('title', __('app.dashboard.title').' · '.__('app.brand'))

@php($hour = now()->hour)
@php($greeting = $hour < 12
    ? __('app.dashboard.greeting_morning')
    : ($hour < 20 ? __('app.dashboard.greeting_afternoon') : __('app.dashboard.greeting_evening')))
@php($overMaxCount = $roster->where('overMax', true)->count())

@section('content')
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ $greeting }}, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm capitalize text-neutral-500 dark:text-neutral-400">{{ $day->translatedFormat('l, j F Y') }}</p>
        </div>

        <form method="GET" action="{{ route('panel.dashboard') }}" class="flex items-center gap-2">
            <label class="relative flex items-center">
                <svg class="pointer-events-none absolute left-3 size-4 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                </svg>
                <input type="date" name="day" data-day-filter value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}"
                       class="rounded-lg border border-neutral-200 bg-white py-1.5 pl-9 pr-3 text-sm text-neutral-700 focus:border-brand-400/60 focus:outline-none focus:ring-2 focus:ring-brand-500/25 dark:border-white/10 dark:bg-white/5 dark:text-neutral-200 [color-scheme:light] dark:[color-scheme:dark]">
            </label>
            @unless ($isToday)
                <a href="{{ route('panel.dashboard') }}"
                   class="rounded-lg px-3 py-1.5 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-white/5">
                    {{ __('app.dashboard.reset_today') }}
                </a>
            @endunless
        </form>
    </header>

    @php($vs = $isToday ? __('app.dashboard.vs_yesterday') : __('app.dashboard.vs_previous_day'))
    @php($workedTrend = $workedDelta === 0 ? __('app.dashboard.no_change') : sprintf('%+d %s', $workedDelta, $vs))
    @php($notClockedTrend = $notClockedDelta === 0 ? __('app.dashboard.no_change') : sprintf('%+d %s', $notClockedDelta, $vs))
    @php($hoursTrend = $secondsDelta === 0 ? __('app.dashboard.no_change') : sprintf('%+.1fh %s', round($secondsDelta / 3600, 1), $vs))
    @php($card = 'relative flex flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900 sm:p-5')
    @php($cardLabel = 'relative z-10 pr-16 text-xs font-semibold uppercase tracking-wide text-neutral-500 dark:text-neutral-400 sm:pr-20')
    @php($cardIcon = 'absolute right-0 top-0 grid size-16 place-items-center rounded-bl-full pb-3 pl-3 sm:size-20 sm:pb-4 sm:pl-4')
    @php($cardValue = 'relative z-10 mt-3 text-2xl font-bold tabular-nums text-neutral-900 dark:text-white sm:text-3xl')
    @php($cardFoot = 'mt-auto border-t border-neutral-200 pt-3 dark:border-neutral-800')
    <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <article class="{{ $card }}">
            <span class="{{ $cardIcon }} bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0 1 18 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3 1.5 1.5 3-3.75"/></svg>
            </span>
            <p class="{{ $cardLabel }}">{{ __('app.dashboard.worked') }}</p>
            <p class="{{ $cardValue }} mb-4">
                {{ $workedCount }}<span class="ml-1 text-sm font-medium text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.worked_of', ['total' => $activeWorkers]) }}</span>
            </p>
            <div class="{{ $cardFoot }}">
                @include('partials.trend', ['delta' => $workedDelta, 'goodWhenUp' => true, 'text' => $workedTrend, 'class' => ''])
            </div>
        </article>

        <article class="{{ $card }}">
            <span class="{{ $cardIcon }} bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M22 10.5h-6m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM4 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 10.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>
            </span>
            <p class="{{ $cardLabel }}">{{ __('app.dashboard.not_clocked_in') }}</p>
            <p class="{{ $cardValue }} mb-4">{{ $notClockedIn }}</p>
            <div class="{{ $cardFoot }}">
                @include('partials.trend', ['delta' => $notClockedDelta, 'goodWhenUp' => false, 'text' => $notClockedTrend, 'class' => ''])
            </div>
        </article>

        <article class="{{ $card }}">
            <span class="{{ $cardIcon }} bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33"/></svg>
            </span>
            <p class="{{ $cardLabel }}">{{ __('app.dashboard.clocked_in_now') }}</p>
            <p class="{{ $cardValue }} mb-4">{{ $clockedInCount }}</p>
            <div class="{{ $cardFoot }}">
                @if ($maxDurationEnabled && $overMaxCount > 0)
                    <p class="flex items-center gap-1 text-xs font-medium text-red-500 dark:text-red-400">
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        {{ $overMaxCount }} {{ __('app.dashboard.over_max_short') }}
                    </p>
                @else
                    <p class="flex items-center gap-1.5 text-xs font-medium text-neutral-500 dark:text-neutral-400">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-green-500"></span>
                        </span>
                        {{ __('app.dashboard.realtime') }}
                    </p>
                @endif
            </div>
        </article>

        <article class="{{ $card }}">
            <span class="{{ $cardIcon }} bg-neutral-200/70 text-neutral-700 dark:bg-white/[0.06] dark:text-neutral-300">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
            </span>
            <p class="{{ $cardLabel }}">{{ __('app.dashboard.hours_logged') }}</p>
            <p class="{{ $cardValue }} mb-4">{{ Duration::format($daySeconds) }}</p>
            <div class="{{ $cardFoot }}">
                @include('partials.trend', ['delta' => $secondsDelta, 'goodWhenUp' => true, 'text' => $hoursTrend, 'class' => ''])
            </div>
        </article>
    </div>

    @if ($geolocationEnabled)
        <section class="mt-8 border-t border-neutral-200 pt-6 dark:border-white/10">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.geolocation_title') }}</h2>
                @if ($geoEntries->isNotEmpty())
                    <a href="{{ route('panel.map.index') }}"
                       class="inline-flex shrink-0 items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-white/5">
                        {{ __('app.dashboard.view_all') }}
                        @include('partials.arrow', ['dir' => 'right', 'class' => 'size-3.5'])
                    </a>
                @endif
            </div>
            @if ($geoEntries->isNotEmpty())
                <div data-hscroll class="no-scrollbar -mx-1 flex cursor-grab gap-3 overflow-x-auto px-1 pb-1">
                    @foreach ($geoEntries as $geo)
                        {{-- La barra mide lo que lleva el turno frente a la duración
                             máxima permitida a ESE trabajador (la suya, o la genérica de
                             empresa). Solo se pinta si el tope está activo: si no, sería
                             una barra contra un límite que nadie aplica. --}}
                        @php($secs = $geo->durationInSeconds())
                        @php($max = $maxDurationEnabled ? $geo->user->effectiveMaxShiftDuration() : null)
                        @php($pct = $max ? max(4, min(100, (int) round($secs / ($max * 60) * 100))) : null)
                        <article class="relative h-44 w-64 shrink-0 select-none overflow-hidden rounded-xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900">
                            <div data-map data-lat="{{ $geo->latitude }}" data-lng="{{ $geo->longitude }}" class="absolute inset-0 z-0"></div>
                            <div class="pointer-events-none absolute inset-0 z-10 bg-gradient-to-t from-neutral-950/90 via-neutral-950/25 to-transparent"></div>
                            @if ($geo->isOpen())
                                <span class="absolute right-3 top-3 z-20 flex size-2.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex size-2.5 rounded-full bg-green-500"></span>
                                </span>
                            @endif
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 p-3 text-white">
                                <p class="truncate text-sm font-semibold">{{ $geo->user->name }}</p>
                                <p class="mt-0.5 text-xs text-white/70">
                                    {{ $geo->clock_in->translatedFormat('D j M') }} ·
                                    @if ($geo->isOpen())
                                        {{ __('app.dashboard.since') }} {{ $geo->clock_in->format('H:i') }}
                                    @else
                                        {{ $geo->clock_in->format('H:i') }} · {{ Duration::format($secs) }}
                                    @endif
                                </p>
                                @if ($pct !== null)
                                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-white/25"
                                         title="{{ __('app.dashboard.shift_progress', ['percent' => $pct, 'max' => $max]) }}">
                                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-red-400' : ($geo->isOpen() ? 'bg-green-400' : 'bg-brand-400') }}"
                                             style="width: {{ $pct }}%"></div>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.geolocation_empty') }}</p>
            @endif
        </section>
    @endif

    {{-- Zona inferior: estado del personal (izq.) + actividad reciente (der.).
         Se parte en 2 columnas solo en 2xl (1536px+): por debajo van a ancho
         completo, para que los filtros del roster quepan sin desbordar (1024–1535). --}}
    <section class="mt-8 grid gap-8 border-t border-neutral-200 pt-6 2xl:grid-cols-2 2xl:gap-0 2xl:divide-x 2xl:divide-neutral-200 dark:border-white/10 dark:2xl:divide-neutral-800">
        <div class="min-w-0 2xl:pr-8">
        <div class="mb-4 sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 sm:mb-0">{{ __('app.dashboard.team_today') }}</h2>

            {{-- Móvil: grid de 2 columnas (Finalizado ocupa la fila entera abajo) para llenar el ancho sin recortes. Escritorio: fila única. --}}
            <div data-segmented class="grid grid-cols-2 gap-0.5 rounded-lg border border-neutral-200 bg-neutral-50 p-0.5 text-xs font-medium dark:border-white/10 dark:bg-white/5 sm:flex sm:w-auto" role="tablist">
                <button type="button" data-roster-filter="all" data-active
                        class="flex min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-md px-2 py-2 text-neutral-500 transition sm:gap-1.5 sm:px-3 sm:justify-start data-[active]:bg-white data-[active]:text-neutral-900 data-[active]:shadow-sm dark:text-neutral-400 dark:data-[active]:bg-neutral-800 dark:data-[active]:text-white">
                    {{ __('app.dashboard.filter_all') }} <span class="tabular-nums opacity-60">{{ $roster->count() }}</span>
                </button>
                <button type="button" data-roster-filter="open"
                        class="flex min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-md px-2 py-2 text-neutral-500 transition sm:gap-1.5 sm:px-3 sm:justify-start data-[active]:bg-white data-[active]:text-green-600 data-[active]:shadow-sm dark:text-neutral-400 dark:data-[active]:bg-neutral-800 dark:data-[active]:text-green-400">
                    <span class="size-1.5 rounded-full bg-green-500"></span>{{ __('app.dashboard.filter_on_shift') }} <span class="tabular-nums opacity-60">{{ $onShiftCount }}</span>
                </button>
                <button type="button" data-roster-filter="paused"
                        class="flex min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-md px-2 py-2 text-neutral-500 transition sm:gap-1.5 sm:px-3 sm:justify-start data-[active]:bg-white data-[active]:text-amber-600 data-[active]:shadow-sm dark:text-neutral-400 dark:data-[active]:bg-neutral-800 dark:data-[active]:text-amber-400">
                    <span class="size-1.5 rounded-full bg-amber-500"></span>{{ __('app.dashboard.filter_paused') }} <span class="tabular-nums opacity-60">{{ $pausedCount }}</span>
                </button>
                <button type="button" data-roster-filter="absent"
                        class="flex min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-md px-2 py-2 text-neutral-500 transition sm:gap-1.5 sm:px-3 sm:justify-start data-[active]:bg-white data-[active]:text-red-600 data-[active]:shadow-sm dark:text-neutral-400 dark:data-[active]:bg-neutral-800 dark:data-[active]:text-red-400">
                    <span class="size-1.5 rounded-full bg-red-500"></span>{{ __('app.dashboard.filter_absent') }} <span class="tabular-nums opacity-60">{{ $absentCount }}</span>
                </button>
                <button type="button" data-roster-filter="done"
                        class="col-span-2 flex min-w-0 items-center justify-center gap-1 whitespace-nowrap rounded-md px-2 py-2 text-neutral-500 transition sm:col-auto sm:gap-1.5 sm:px-3 sm:justify-start data-[active]:bg-white data-[active]:text-neutral-900 data-[active]:shadow-sm dark:text-neutral-400 dark:data-[active]:bg-neutral-800 dark:data-[active]:text-white">
                    <span class="size-1.5 rounded-full bg-neutral-400 dark:bg-neutral-500"></span>{{ __('app.dashboard.filter_done') }} <span class="tabular-nums opacity-60">{{ $doneCount }}</span>
                </button>
            </div>
        </div>

        <div class="space-y-2" data-roster-list>
            @foreach ($roster as $row)
                <div data-roster-row data-status="{{ $row->status }}"
                     class="flex items-center justify-between gap-3 rounded-xl border bg-white px-4 py-3 dark:bg-neutral-900 {{ $row->overMax ? 'border-red-300 dark:border-red-500/40' : 'border-neutral-200 dark:border-neutral-800' }}">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($row->status === 'open')
                            <span class="relative flex size-2.5 shrink-0">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                                <span class="relative inline-flex size-2.5 rounded-full bg-green-500"></span>
                            </span>
                        @elseif ($row->status === 'paused')
                            <span class="size-2.5 shrink-0 rounded-full bg-amber-500"></span>
                        @elseif ($row->status === 'absent')
                            <span class="size-2.5 shrink-0 rounded-full bg-red-500"></span>
                        @else
                            <span class="size-2.5 shrink-0 rounded-full bg-neutral-300 dark:bg-neutral-600"></span>
                        @endif
                        <a href="{{ route('panel.users.edit', $row->id) }}" title="{{ __('app.users.edit') }}"
                           class="truncate text-sm font-medium text-neutral-900 transition hover:text-brand-600 dark:text-white dark:hover:text-brand-400">{{ $row->name }}</a>
                        @if ($maxDurationEnabled && $row->overMax)
                            <span class="inline-flex shrink-0 items-center rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-red-700 ring-1 ring-inset ring-red-300 dark:text-red-400 dark:ring-red-500/30" title="{{ __('app.dashboard.over_max_duration') }}">{{ __('app.dashboard.over_max_short') }}</span>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-3 text-sm">
                        @if ($row->status === 'open')
                            <span class="font-mono font-semibold tabular-nums {{ $row->overMax ? 'text-red-600 dark:text-red-400' : 'text-neutral-700 dark:text-neutral-200' }}"
                                  data-elapsed data-start="{{ $row->segmentStart->timestamp }}" data-base="{{ $row->workedBefore }}">–:––:––</span>
                            <span class="hidden text-neutral-500 dark:text-neutral-400 sm:inline">
                                {{ __('app.dashboard.since') }} {{ $row->clockIn->format('H:i') }}@unless ($row->clockIn->isToday()) · {{ $row->clockIn->format('d/m') }}@endunless
                            </span>
                        @elseif ($row->status === 'paused')
                            @if ($row->todaySeconds > 0)
                                <span class="tabular-nums text-neutral-500 dark:text-neutral-400">{{ Duration::format($row->todaySeconds) }} {{ __('app.dashboard.today_short') }}</span>
                            @endif
                            <span class="rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/25">{{ __('app.dashboard.status_paused') }}</span>
                        @elseif ($row->status === 'done')
                            <span class="tabular-nums text-neutral-500 dark:text-neutral-400">{{ Duration::format($row->todaySeconds) }} {{ __('app.dashboard.today_short') }}</span>
                            <span class="hidden rounded-md bg-neutral-100 px-2 py-0.5 text-xs text-neutral-500 dark:bg-white/5 dark:text-neutral-400 sm:inline">{{ __('app.dashboard.status_done') }}</span>
                        @else
                            <span class="rounded-md bg-red-50 px-2 py-0.5 text-xs font-medium text-red-600 ring-1 ring-inset ring-red-200 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/25">{{ __('app.dashboard.filter_absent') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($roster->isEmpty())
                <p class="text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.nobody_clocked_in') }}</p>
            @endif
            <p data-roster-empty="open" class="hidden py-6 text-center text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.nobody_clocked_in') }}</p>
            <p data-roster-empty="paused" class="hidden py-6 text-center text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.none_paused') }}</p>
            <p data-roster-empty="absent" class="hidden py-6 text-center text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.all_clocked_in') }}</p>
            <p data-roster-empty="done" class="hidden py-6 text-center text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.none_finished') }}</p>
        </div>
        </div>{{-- /izquierda --}}

        <div class="min-w-0 2xl:pl-8">
            <div class="mb-3 flex items-center gap-3">
                <h2 class="shrink-0 text-sm font-semibold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">{{ __('app.dashboard.recent_activity') }}</h2>

                @if ($feed->isNotEmpty())
                    <label class="relative ml-auto w-full max-w-xs">
                        <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-neutral-500 dark:text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/>
                        </svg>
                        <input type="search" data-feed-filter placeholder="{{ __('app.dashboard.filter_placeholder') }}"
                               class="w-full rounded-lg border border-neutral-200 bg-neutral-50 py-1.5 pl-9 pr-3 text-sm text-neutral-700 placeholder:text-neutral-400 focus:border-brand-400/60 focus:outline-none focus:ring-2 focus:ring-brand-500/25 dark:border-white/10 dark:bg-white/5 dark:text-neutral-200 dark:placeholder:text-neutral-500">
                    </label>
                @endif
            </div>

            @if ($feed->isNotEmpty())
                <div class="divide-y divide-neutral-200 dark:divide-white/10" data-feed-list>
                    @foreach ($feed as $event)
                        <div data-feed-row data-feed-name="{{ Str::lower($event->name) }}" class="flex items-center gap-3 py-3">
                            @include('partials.avatar', ['name' => $event->name, 'url' => $event->avatar, 'class' => 'size-10', 'text' => 'text-sm'])
                            <div class="min-w-0 flex-1">
                                @if ($event->id)
                                    <a href="{{ route('panel.users.edit', $event->id) }}" title="{{ __('app.users.edit') }}"
                                       class="block truncate text-sm font-medium text-neutral-900 transition hover:text-brand-600 dark:text-white dark:hover:text-brand-400">{{ $event->name }}</a>
                                @else
                                    <p class="truncate text-sm font-medium text-neutral-900 dark:text-white">{{ $event->name }}</p>
                                @endif
                                <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $event->at->diffForHumans() }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2.5">
                                <span class="font-mono text-xs tabular-nums text-neutral-500 dark:text-neutral-400">{{ $event->at->format('H:i') }}</span>
                                @if ($event->type === 'in')
                                    <span class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-0.5 text-xs font-semibold text-green-600 ring-1 ring-inset ring-green-200 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/25">
                                        <svg class="size-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M14.78 5.22a.75.75 0 0 1 0 1.06L6.56 14.5H12a.75.75 0 0 1 0 1.5H4.75a.75.75 0 0 1-.75-.75V7.75a.75.75 0 0 1 1.5 0v5.44l8.22-8.22a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd"/></svg>
                                        {{ __('app.dashboard.event_in') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-md bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-600 ring-1 ring-inset ring-red-200 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/25">
                                        <svg class="size-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 1 0-1.06l8.22-8.22H8a.75.75 0 0 1 0-1.5h7.25a.75.75 0 0 1 .75.75V12a.75.75 0 0 1-1.5 0V6.56l-8.22 8.22a.75.75 0 0 1-1.06 0Z" clip-rule="evenodd"/></svg>
                                        {{ __('app.dashboard.event_out') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <p data-feed-empty class="hidden py-6 text-center text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.feed_no_results') }}</p>
            @else
                <p class="text-sm text-neutral-500 dark:text-neutral-600">{{ __('app.dashboard.feed_empty') }}</p>
            @endif
        </div>
    </section>
@endsection

@if ($geolocationEnabled)
    @push('head')
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    @endpush
    @push('scripts')
        <script defer src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    @endpush
@endif

@push('scripts')
    <script>
        // Contadores en vivo de la jornada abierta: segmento actual + lo trabajado
        // antes de la pausa (data-base), sin contar la pausa.
        (function () {
            const timers = document.querySelectorAll('[data-elapsed]');
            if (! timers.length) return;

            const pad = n => String(n).padStart(2, '0');
            const tick = () => timers.forEach(el => {
                const base = parseInt(el.dataset.base, 10) || 0;
                const s = Math.max(0, base + Math.floor(Date.now() / 1000 - parseInt(el.dataset.start, 10)));
                el.textContent = `${pad(Math.floor(s / 3600))}:${pad(Math.floor(s / 60) % 60)}:${pad(s % 60)}`;
            });
            tick();
            setInterval(tick, 1000);
        })();

        (function () {
            const tabs = document.querySelectorAll('[data-roster-filter]');
            if (! tabs.length) return;

            const rows = document.querySelectorAll('[data-roster-row]');
            const empties = document.querySelectorAll('[data-roster-empty]');

            tabs.forEach(tab => tab.addEventListener('click', () => {
                const mode = tab.dataset.rosterFilter;
                tabs.forEach(t => t.toggleAttribute('data-active', t === tab));

                let shown = 0;
                rows.forEach(row => {
                    const show = mode === 'all' || row.dataset.status === mode;
                    row.classList.toggle('hidden', ! show);
                    if (show) shown++;
                });
                empties.forEach(e => e.classList.toggle('hidden', ! (shown === 0 && e.dataset.rosterEmpty === mode)));
            }));
        })();

        (function () {
            const input = document.querySelector('[data-feed-filter]');
            if (! input) return;

            const rows = document.querySelectorAll('[data-feed-row]');
            const empty = document.querySelector('[data-feed-empty]');

            input.addEventListener('input', () => {
                const q = input.value.trim().toLowerCase();
                let shown = 0;
                rows.forEach(row => {
                    const match = row.dataset.feedName.includes(q);
                    row.classList.toggle('hidden', ! match);
                    if (match) shown++;
                });
                empty?.classList.toggle('hidden', shown !== 0);
            });
        })();

        (function () {
            document.querySelectorAll('[data-hscroll]').forEach(el => {
                let down = false, startX = 0, startLeft = 0;
                el.addEventListener('pointerdown', e => {
                    down = true;
                    startX = e.clientX;
                    startLeft = el.scrollLeft;
                    el.classList.add('cursor-grabbing');
                });
                el.addEventListener('pointermove', e => {
                    if (! down) return;
                    el.scrollLeft = startLeft - (e.clientX - startX);
                });
                const up = () => {
                    down = false;
                    el.classList.remove('cursor-grabbing');
                };
                el.addEventListener('pointerup', up);
                el.addEventListener('pointerleave', up);
            });
        })();

        window.addEventListener('load', function () {
            if (typeof L === 'undefined') return;

            const tiles = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';

            document.querySelectorAll('[data-map]').forEach(el => {
                const lat = parseFloat(el.dataset.lat), lng = parseFloat(el.dataset.lng);
                if (Number.isNaN(lat) || Number.isNaN(lng)) return;

                const map = L.map(el, {
                    center: [lat, lng], zoom: 15,
                    zoomControl: false, attributionControl: false,
                    dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                    boxZoom: false, keyboard: false, touchZoom: false, tap: false,
                });
                L.tileLayer(tiles, { maxZoom: 19, subdomains: 'abc' }).addTo(map);
                L.circleMarker([lat, lng], {
                    radius: 7, weight: 2, color: '#ffffff', fillOpacity: 1,
                    fillColor: getComputedStyle(document.documentElement)
                        .getPropertyValue('--color-brand-600').trim(),
                }).addTo(map);
            });
        });
    </script>
@endpush
