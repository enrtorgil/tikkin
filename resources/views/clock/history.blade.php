@extends('layouts.worker')

@use('App\Support\Duration')

@section('title', __('app.clock.history_title').' · '.__('app.brand'))

@php($badge = 'inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide ring-1 ring-inset')

@section('content')
    <div class="mx-auto w-full max-w-2xl">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('clock.show') }}"
               class="inline-flex items-center gap-1 text-sm font-medium text-neutral-500 transition hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200">
                @include('partials.arrow', ['dir' => 'left'])
                {{ __('app.clock.back_to_clock') }}
            </a>

            <button type="button" data-request-create
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-300 px-3 py-1.5 text-sm font-medium text-neutral-600 transition hover:bg-neutral-50 dark:border-neutral-700 dark:text-neutral-300 dark:hover:bg-neutral-800">
                {{ __('app.clock.request_new') }}
            </button>
        </div>

        <header class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.clock.history_title') }}</h1>

            <nav class="flex items-center gap-1">
                <a href="{{ route('clock.history', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"
                   aria-label="{{ __('app.clock.previous_month') }}"
                   class="rounded-lg p-1.5 text-neutral-500 transition hover:bg-neutral-200/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
                    </svg>
                </a>
                <span class="min-w-32 text-center text-sm font-semibold capitalize text-neutral-800 dark:text-neutral-200">
                    {{ $month->translatedFormat('F Y') }}
                </span>
                @if ($month->lt(now()->startOfMonth()))
                    <a href="{{ route('clock.history', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"
                       aria-label="{{ __('app.clock.next_month') }}"
                       class="rounded-lg p-1.5 text-neutral-500 transition hover:bg-neutral-200/60 hover:text-neutral-900 dark:text-neutral-400 dark:hover:bg-white/5 dark:hover:text-white">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                        </svg>
                    </a>
                @else
                    <span class="p-1.5 text-neutral-300 dark:text-neutral-700" aria-hidden="true">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                        </svg>
                    </span>
                @endif
            </nav>
        </header>

        <div class="mt-4 flex items-center justify-between rounded-xl border border-neutral-200 bg-white px-4 py-3 dark:border-neutral-800 dark:bg-neutral-900">
            <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">{{ __('app.clock.month_total') }}</p>
            <p class="font-mono text-lg font-bold tabular-nums text-neutral-900 dark:text-white">{{ Duration::format($monthSeconds) }}</p>
        </div>

        <div class="mt-6 space-y-4">
            @forelse ($days as $date => $day)
                <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900">
                    <header class="flex items-center justify-between gap-3 border-b border-neutral-100 px-4 py-2.5 dark:border-neutral-800">
                        <h2 class="text-sm font-semibold capitalize text-neutral-900 dark:text-white">
                            {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, j M') }}
                        </h2>
                        <p class="text-xs text-neutral-500">
                            {{ __('app.clock.total_label') }}
                            <span class="ml-1 font-mono text-sm font-semibold tabular-nums text-neutral-800 dark:text-neutral-200">{{ Duration::format($day['totalSeconds']) }}</span>
                            @if ($day['breakSeconds'] > 0)
                                <span class="ml-2">{{ __('app.clock.break_label') }}
                                    <span class="ml-1 font-mono font-semibold tabular-nums">{{ Duration::format($day['breakSeconds']) }}</span>
                                </span>
                            @endif
                        </p>
                    </header>

                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @foreach ($day['rows'] as $row)
                            @if ($row['type'] === 'entry')
                                @php($entry = $row['entry'])
                                @php($isPending = in_array($entry->id, $pendingEntryIds, true))
                                <div class="flex items-center gap-3 px-4 py-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-500/10 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                        </svg>
                                    </span>
                                    <p class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1 text-sm text-neutral-700 dark:text-neutral-300">
                                        <span class="tabular-nums">{{ $entry->clock_in->format('H:i') }}@if ($entry->clock_out) → {{ $entry->clock_out->format('H:i') }}@endif</span>
                                        @if ($entry->clock_out === null)
                                            <span class="{{ $badge }} bg-green-100 text-green-700 ring-green-300 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/30">{{ __('app.clock.open_badge') }}</span>
                                        @elseif ($entry->closed_automatically)
                                            <span class="{{ $badge }} bg-amber-100 text-amber-700 ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30">{{ __('app.clock.auto_closed') }}</span>
                                        @endif
                                        @if ($isPending)
                                            <span class="{{ $badge }} bg-amber-100 text-amber-700 ring-amber-300 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/30">{{ __('app.incidents.status_pending') }}</span>
                                        @elseif ($entry->edited_by)
                                            <span class="{{ $badge }} bg-sky-100 text-sky-700 ring-sky-300 dark:bg-sky-500/10 dark:text-sky-400 dark:ring-sky-500/30">{{ __('app.clock.badge_correction') }}</span>
                                        @endif
                                    </p>
                                    <p class="font-mono text-sm font-semibold tabular-nums text-neutral-600 dark:text-neutral-300">
                                        {{ Duration::format($entry->durationInSeconds()) }}
                                    </p>
                                    @unless ($isPending)
                                        <button type="button" data-request
                                                data-entry-id="{{ $entry->id }}"
                                                data-open="{{ $entry->clock_out === null ? '1' : '0' }}"
                                                data-clock-in="{{ $entry->clock_in->format('Y-m-d\TH:i') }}"
                                                data-clock-out="{{ $entry->clock_out?->format('Y-m-d\TH:i') }}"
                                                data-label="{{ $entry->clock_in->translatedFormat('D j M').' · '.$entry->clock_in->format('H:i').' → '.($entry->clock_out?->format('H:i') ?? __('app.clock.open_badge')) }}"
                                                aria-label="{{ __('app.clock.request_change') }}" title="{{ __('app.clock.request_change') }}"
                                                class="shrink-0 rounded-md p-1.5 text-neutral-500 dark:text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-white/5 dark:hover:text-neutral-200">
                                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                                            </svg>
                                        </button>
                                    @endunless
                                </div>
                            @else
                                <div class="flex items-center gap-3 bg-neutral-50 px-4 py-2 dark:bg-neutral-950/40">
                                    <span class="grid size-8 shrink-0 place-items-center text-neutral-500 dark:text-neutral-500">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 9v6m-4.5 0V9M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                        </svg>
                                    </span>
                                    <p class="min-w-0 flex-1 text-xs text-neutral-500">
                                        {{ __('app.clock.break_label') }} · {{ $row['from']->format('H:i') }} – {{ $row['to']->format('H:i') }}
                                    </p>
                                    <p class="font-mono text-xs font-medium tabular-nums text-neutral-500 dark:text-neutral-400">
                                        {{ Duration::format($row['seconds']) }}
                                    </p>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="rounded-xl border border-dashed border-neutral-300 px-4 py-10 text-center text-sm text-neutral-500 dark:border-neutral-700">
                    {{ __('app.clock.history_empty') }}
                </p>
            @endforelse
        </div>
    </div>

    @php($dialogInput = 'block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-base text-neutral-900 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/25 sm:text-sm dark:border-white/10 dark:bg-white/5 dark:text-white')
    @php($dialogLabel = 'mb-1.5 block text-sm font-medium text-neutral-700 dark:text-neutral-300')

    {{-- Solicitud de corrección: el fichaje es inamovible, el cambio lo aprueba un admin --}}
    <dialog id="request-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <form method="POST" action="{{ route('clock.request') }}" class="p-5">
            @csrf
            <input type="hidden" name="entry_id">

            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.clock.request_title') }}</h2>
            <p data-request-range class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"></p>

            <div class="mt-4 flex gap-2">
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="type" value="edit" class="peer sr-only" checked>
                    <span class="flex items-center justify-center rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-500/10 peer-checked:text-brand-700 dark:border-neutral-700 dark:text-neutral-300 dark:peer-checked:border-brand-400/60 dark:peer-checked:bg-brand-500/15 dark:peer-checked:text-brand-300">
                        {{ __('app.clock.request_type_edit') }}
                    </span>
                </label>
                <label data-request-delete class="flex-1 cursor-pointer">
                    <input type="radio" name="type" value="delete" class="peer sr-only">
                    <span class="flex items-center justify-center rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-600 transition peer-checked:border-red-400 peer-checked:bg-red-50 peer-checked:text-red-700 dark:border-neutral-700 dark:text-neutral-300 dark:peer-checked:border-red-400/60 dark:peer-checked:bg-red-500/10 dark:peer-checked:text-red-400">
                        {{ __('app.clock.request_type_delete') }}
                    </span>
                </label>
            </div>

            <p data-request-open-hint class="mt-4 hidden rounded-lg bg-green-50 px-3 py-2 text-xs text-green-800 dark:bg-green-500/10 dark:text-green-300">
                {{ __('app.clock.request_open_hint') }}
            </p>

            {{-- Horas propuestas (solo al corregir) --}}
            <div data-request-times class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="proposed_clock_in" class="{{ $dialogLabel }}">{{ __('app.clock.proposed_clock_in') }}</label>
                    <input id="proposed_clock_in" name="proposed_clock_in" type="datetime-local" required class="{{ $dialogInput }}">
                </div>
                <div data-request-clock-out>
                    <label for="proposed_clock_out" class="{{ $dialogLabel }}">{{ __('app.clock.proposed_clock_out') }}</label>
                    <input id="proposed_clock_out" name="proposed_clock_out" type="datetime-local" class="{{ $dialogInput }}">
                </div>
            </div>

            <div class="mt-4">
                <label for="request_reason" class="{{ $dialogLabel }}">{{ __('app.clock.request_reason') }}</label>
                <textarea id="request_reason" name="reason" rows="3" required minlength="5" maxlength="1000"
                          placeholder="{{ __('app.clock.request_reason_placeholder') }}" class="{{ $dialogInput }}"></textarea>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" data-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.cancel') }}
                </button>
                <button type="submit"
                        class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                    {{ __('app.clock.request_submit') }}
                </button>
            </div>
        </form>
    </dialog>

    {{-- Alta de un fichaje olvidado: crea una incidencia pendiente de aprobación --}}
    <dialog id="request-create-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <form method="POST" action="{{ route('clock.request-create') }}" class="p-5">
            @csrf

            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.clock.request_new_title') }}</h2>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.clock.request_new_hint') }}</p>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="new_clock_in" class="{{ $dialogLabel }}">{{ __('app.clock.proposed_clock_in') }}</label>
                    <input id="new_clock_in" name="proposed_clock_in" type="datetime-local" required class="{{ $dialogInput }}">
                </div>
                <div>
                    <label for="new_clock_out" class="{{ $dialogLabel }}">{{ __('app.clock.proposed_clock_out') }}</label>
                    <input id="new_clock_out" name="proposed_clock_out" type="datetime-local" class="{{ $dialogInput }}">
                </div>
            </div>

            <div class="mt-4">
                <label for="create_reason" class="{{ $dialogLabel }}">{{ __('app.clock.request_reason') }}</label>
                <textarea id="create_reason" name="reason" rows="3" required minlength="5" maxlength="1000"
                          placeholder="{{ __('app.clock.request_reason_placeholder') }}" class="{{ $dialogInput }}"></textarea>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" data-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.cancel') }}
                </button>
                <button type="submit"
                        class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                    {{ __('app.clock.request_submit') }}
                </button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        (function () {
            const dialog = document.getElementById('request-dialog');
            const times = dialog.querySelector('[data-request-times]');
            const timeInputs = times.querySelectorAll('input');
            const clockOut = dialog.querySelector('[data-request-clock-out]');
            const deleteOption = dialog.querySelector('[data-request-delete]');
            const openHint = dialog.querySelector('[data-request-open-hint]');

            // Turno en curso: no hay salida que proponer ni fichaje que eliminar,
            // solo se corrige la hora de entrada.
            let isOpenEntry = false;

            function setType(isEdit) {
                times.classList.toggle('hidden', ! isEdit);
                timeInputs.forEach(input => input.disabled = ! isEdit);
                clockOut.classList.toggle('hidden', isOpenEntry);
                times.classList.toggle('sm:grid-cols-2', ! isOpenEntry);
                if (isOpenEntry) dialog.querySelector('[name=proposed_clock_out]').disabled = true;
            }

            document.querySelectorAll('[data-request]').forEach(button => {
                button.addEventListener('click', () => {
                    isOpenEntry = button.dataset.open === '1';
                    dialog.querySelector('[name=entry_id]').value = button.dataset.entryId;
                    dialog.querySelector('[name=proposed_clock_in]').value = button.dataset.clockIn;
                    dialog.querySelector('[name=proposed_clock_out]').value = button.dataset.clockOut || '';
                    dialog.querySelector('[name=reason]').value = '';
                    dialog.querySelector('[data-request-range]').textContent = button.dataset.label;
                    dialog.querySelector('input[name=type][value=edit]').checked = true;
                    deleteOption.classList.toggle('hidden', isOpenEntry);
                    openHint.classList.toggle('hidden', ! isOpenEntry);
                    setType(true);
                    dialog.showModal();
                });
            });

            dialog.querySelectorAll('input[name=type]').forEach(radio => {
                radio.addEventListener('change', () => {
                    setType(dialog.querySelector('input[name=type]:checked').value === 'edit');
                });
            });

            dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        })();

        (function () {
            const dialog = document.getElementById('request-create-dialog');
            const open = document.querySelector('[data-request-create]');
            if (! dialog || ! open) return;

            open.addEventListener('click', () => {
                dialog.querySelector('form').reset();
                dialog.showModal();
            });
            dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
        })();
    </script>
@endpush
