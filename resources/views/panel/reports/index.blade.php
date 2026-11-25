@extends('layouts.app')

@use('App\Support\Numbers')

@section('title', __('app.reports.title').' · '.__('app.brand'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700')
@php($labelClasses = 'mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.reports.title') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.reports.subtitle') }}</p>
    </div>

    {{-- Filtros: se aplican al instante (sin botón de previsualizar) --}}
    <form method="GET" action="{{ route('panel.reports.index') }}" data-report-filters
          class="mb-6 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <div class="min-w-48 grow">
            <label for="worker_id" class="{{ $labelClasses }}">{{ __('app.reports.worker') }}</label>
            <div class="ss-stretch flex items-center gap-2">
                <select id="worker_id" name="worker_id" data-report-filter data-searchable class="{{ $inputClasses }}">
                    <option value="">{{ __('app.reports.all_workers') }}</option>
                    @foreach ($workers as $worker)
                        <option value="{{ $worker->id }}" @selected($workerId == $worker->id)>{{ $worker->name }}@unless ($worker->active) — {{ __('app.users.inactive') }}@endunless</option>
                    @endforeach
                </select>
                <button type="button" data-month-picker-open
                        class="shrink-0 whitespace-nowrap rounded-md px-3 py-2 text-sm font-medium text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.reports.pick_month') }}
                </button>
            </div>
        </div>
        <div class="min-w-32 grow">
            <label for="from" class="{{ $labelClasses }}">{{ __('app.reports.from') }}</label>
            <input id="from" name="from" type="date" value="{{ $from->format('Y-m-d') }}" required data-report-filter class="{{ $inputClasses }}">
        </div>
        <div class="min-w-32 grow">
            <label for="to" class="{{ $labelClasses }}">{{ __('app.reports.to') }}</label>
            <input id="to" name="to" type="date" value="{{ $to->format('Y-m-d') }}" required data-report-filter class="{{ $inputClasses }}">
        </div>
        <button type="button" data-dialog-open="zip-dialog"
                class="grow whitespace-nowrap rounded-md px-4 py-2 text-center text-sm font-semibold text-neutral-700 ring-1 ring-inset ring-neutral-300 hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
            {{ __('app.reports.download_all') }}
        </button>
    </form>

    {{-- El ZIP puede salir en cualquiera de las dos versiones, así que se elige antes. --}}
    <dialog id="zip-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <div class="p-5">
            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.reports.download_all') }}</h2>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                {{ __('app.reports.zip_hint', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]) }}
            </p>

            <div class="mt-4 space-y-2">
                <a href="{{ route('panel.reports.zip', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                   data-dialog-close
                   class="block rounded-lg px-4 py-3 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:ring-neutral-700 dark:hover:bg-white/5">
                    <span class="block text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.reports.download_pdf_detailed') }}</span>
                    <span class="mt-0.5 block text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.reports.detailed_hint') }}</span>
                </a>
                <a href="{{ route('panel.reports.zip', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'variant' => 'simple']) }}"
                   data-dialog-close
                   class="block rounded-lg px-4 py-3 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:ring-neutral-700 dark:hover:bg-white/5">
                    <span class="block text-sm font-semibold text-neutral-900 dark:text-white">{{ __('app.reports.download_pdf_simple') }}</span>
                    <span class="mt-0.5 block text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.reports.simple_hint') }}</span>
                </a>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" data-dialog-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.cancel') }}
                </button>
            </div>
        </div>
    </dialog>

    {{-- Atajo para elegir un mes natural completo: rellena "desde"/"hasta" y envía el filtro. --}}
    <dialog id="month-picker" class="m-auto w-[calc(100%_-_2rem)] max-w-xs rounded-lg bg-white p-0 shadow-2xl backdrop:bg-neutral-950/50 dark:bg-neutral-900 dark:text-neutral-100">
        <div class="p-5">
            <div class="mb-4 flex items-center justify-between">
                <button type="button" data-month-year-prev aria-label="{{ __('app.reports.previous_year') }}"
                        class="rounded-md p-1.5 text-neutral-500 transition hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-white/5">
                    @include('partials.arrow', ['dir' => 'left', 'class' => 'size-4'])
                </button>
                <span data-month-year-label class="text-sm font-semibold tabular-nums text-neutral-900 dark:text-white"></span>
                <button type="button" data-month-year-next aria-label="{{ __('app.reports.next_year') }}"
                        class="rounded-md p-1.5 text-neutral-500 transition hover:bg-neutral-100 dark:text-neutral-400 dark:hover:bg-white/5">
                    @include('partials.arrow', ['dir' => 'right', 'class' => 'size-4'])
                </button>
            </div>

            <div class="grid grid-cols-3 gap-2" data-month-grid>
                @for ($m = 1; $m <= 12; $m++)
                    <button type="button" data-month="{{ $m }}"
                            class="month-option rounded-md px-2 py-2 text-sm font-medium capitalize text-neutral-700 ring-1 ring-inset ring-neutral-200 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-white/5">
                        {{ \Illuminate\Support\Carbon::create(2000, $m, 1)->translatedFormat('M') }}
                    </button>
                @endfor
            </div>

            <div class="mt-4 flex justify-end">
                <button type="button" data-month-picker-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.cancel') }}
                </button>
            </div>
        </div>
    </dialog>

    @push('scripts')
        <script>
            // Filtros de informes inmediatos: al cambiar cualquiera, se recarga la previsualización
            (function () {
                const form = document.querySelector('[data-report-filters]');
                if (! form) return;
                form.querySelectorAll('[data-report-filter]').forEach(el =>
                    el.addEventListener('change', () => { if (form.reportValidity()) form.submit(); }));
            })();

            // Selector de mes: atajo que rellena "desde"/"hasta" con un mes natural completo.
            (function () {
                const dialog = document.getElementById('month-picker');
                const openBtn = document.querySelector('[data-month-picker-open]');
                const form = document.querySelector('[data-report-filters]');
                if (! dialog || ! openBtn || ! form) return;

                const fromInput = form.querySelector('#from');
                const toInput = form.querySelector('#to');
                const yearLabel = dialog.querySelector('[data-month-year-label]');
                const monthButtons = Array.from(dialog.querySelectorAll('[data-month]'));

                const pad = (n) => String(n).padStart(2, '0');
                const toISO = (y, m, d) => `${y}-${pad(m)}-${pad(d)}`;
                const daysInMonth = (y, m) => new Date(y, m, 0).getDate();
                const todayISO = () => { const d = new Date(); return toISO(d.getFullYear(), d.getMonth() + 1, d.getDate()); };

                let year = new Date().getFullYear();

                // Si "desde"/"hasta" ya son exactamente un mes natural, se abre en ese año con el mes marcado.
                const currentSelection = () => {
                    if (! fromInput.value || ! toInput.value) return null;
                    const [fy, fm, fd] = fromInput.value.split('-').map(Number);
                    if (fd !== 1) return null;
                    const lastDay = toISO(fy, fm, daysInMonth(fy, fm));
                    if (toInput.value === lastDay || (toInput.value === todayISO() && lastDay >= todayISO())) {
                        return { year: fy, month: fm };
                    }
                    return null;
                };

                let selected = null;

                const paint = () => {
                    yearLabel.textContent = year;
                    monthButtons.forEach((btn) => btn.classList.toggle(
                        'is-selected',
                        selected && selected.year === year && selected.month === Number(btn.dataset.month),
                    ));
                };

                openBtn.addEventListener('click', () => {
                    selected = currentSelection();
                    year = selected ? selected.year : new Date().getFullYear();
                    paint();
                    dialog.showModal();
                });

                dialog.querySelector('[data-month-year-prev]').addEventListener('click', () => { year--; paint(); });
                dialog.querySelector('[data-month-year-next]').addEventListener('click', () => { year++; paint(); });
                dialog.querySelector('[data-month-picker-close]').addEventListener('click', () => dialog.close());

                monthButtons.forEach((btn) => btn.addEventListener('click', () => {
                    const month = Number(btn.dataset.month);
                    const now = new Date();
                    let to = toISO(year, month, daysInMonth(year, month));
                    if (year === now.getFullYear() && month === now.getMonth() + 1) to = todayISO();

                    fromInput.value = toISO(year, month, 1);
                    toInput.value = to;
                    dialog.close();
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }));
            })();
        </script>
    @endpush

    <div class="space-y-6">
        @foreach ($reports as $report)
            <div class="overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-100 px-5 py-4 dark:border-neutral-800">
                    <div>
                        <h2>@include('partials.user-link', [
                            'id' => $report->worker->id,
                            'name' => $report->worker->name,
                            'role' => $report->worker->role,
                            'weight' => 'font-semibold',
                        ])</h2>
                        <p class="text-xs text-neutral-500">
                            {{ $report->worker->nif }} · {{ __('app.reports.entries_count', ['count' => $report->entries->count()]) }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('panel.reports.pdf', ['user' => $report->worker, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'variant' => 'simple']) }}"
                           class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-semibold text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                            {{ __('app.reports.download_pdf_simple') }}
                        </a>
                        <a href="{{ route('panel.reports.pdf', ['user' => $report->worker, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                           class="whitespace-nowrap rounded-md bg-neutral-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                            {{ __('app.reports.download_pdf_detailed') }}
                        </a>
                    </div>
                </div>

                @foreach ($report->carriedOverEntries() as $entry)
                    @php($minutes = intdiv($entry->durationInSeconds(), 60))
                    <p class="brand-note border-b border-brand-200 bg-brand-50 px-5 py-2 text-xs text-brand-700 dark:bg-brand-500/10 dark:text-brand-300">
                        {{ __('app.reports.carried_over', [
                            'start' => $entry->clock_in->format('d/m/Y H:i'),
                            'end' => $entry->clock_out->format('d/m/Y H:i'),
                            'hours' => intdiv($minutes, 60).':'.sprintf('%02d', $minutes % 60),
                        ]) }}
                    </p>
                @endforeach

                @if ($report->openEntriesCount > 0)
                    <p class="border-b border-amber-100 bg-amber-50 px-5 py-2 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        {{ __('app.reports.open_entries_note', ['count' => $report->openEntriesCount]) }}
                    </p>
                @endif

                @if ($report->hasWeekOverCap)
                    <p class="border-b border-red-100 bg-red-50 px-5 py-2 text-xs text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
                        {{ __('app.reports.weekly_cap_note', ['hours' => Numbers::trim($report->maxWeeklyHours), 'cap' => \App\Support\WorkerReport::WEEKLY_CAP_HOURS]) }}
                    </p>
                @elseif ($report->hasWeekOverContract)
                    <p class="border-b border-amber-100 bg-amber-50 px-5 py-2 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        {{ __('app.reports.weekly_contract_note', [
                            'hours' => Numbers::trim($report->maxWeeklyHours),
                            'contract' => Numbers::trim($report->contractWeeklyHours),
                        ]) }}
                    </p>
                @endif

                @if (! is_null($annualOvertime) && $annualOvertime > 0)
                    <p class="border-b px-5 py-2 text-xs {{ $annualOvertime >= \App\Support\WorkerReport::ANNUAL_OVERTIME_CAP ? 'border-red-100 bg-red-50 text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300' : 'border-amber-100 bg-amber-50 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300' }}">
                        {{ __('app.reports.annual_overtime_note', ['hours' => Numbers::trim($annualOvertime), 'cap' => \App\Support\WorkerReport::ANNUAL_OVERTIME_CAP]) }}
                    </p>
                @endif

                @if ($report->hasAbsenceConflict)
                    <p class="border-b border-red-100 bg-red-50 px-5 py-2 text-xs text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
                        {{ __('app.reports.absence_conflict') }}
                    </p>
                @endif

                @if ($report->entries->isEmpty())
                    <p class="px-5 py-6 text-sm text-neutral-500">{{ __('app.reports.no_entries') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="report-entries w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-neutral-500">
                                    <th class="py-2.5">{{ __('app.reports.date') }}</th>
                                    <th class="py-2.5">{{ __('app.reports.clock_in') }}</th>
                                    <th class="py-2.5">{{ __('app.reports.clock_out') }}</th>
                                    <th class="py-2.5 text-right">
                                        <span class="label-full">{{ __('app.reports.duration') }}</span>
                                        <span class="label-short">{{ __('app.reports.duration_short') }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($report->entries as $entry)
                                    <tr class="border-t border-neutral-100 dark:border-neutral-800">
                                        <td class="whitespace-nowrap py-2">
                                            <span class="label-full">{{ $entry->clock_in->translatedFormat('D j M Y') }}</span>
                                            <span class="label-short">{{ $entry->clock_in->format('d/m/Y') }}</span>
                                        </td>
                                        <td class="whitespace-nowrap py-2 tabular-nums">{{ $entry->clock_in->format('H:i') }}</td>
                                        <td class="py-2 tabular-nums">
                                            {{ $entry->clock_out->format('H:i') }}
                                            @if ($entry->closed_automatically)
                                                <span class="ml-1 text-xs text-amber-600 dark:text-amber-400">({{ __('app.reports.auto_closed_mark') }})</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap py-2 text-right font-mono tabular-nums">
                                            @php($minutes = intdiv($entry->durationInSeconds(), 60))
                                            {{ intdiv($minutes, 60) }}:{{ sprintf('%02d', $minutes % 60) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-3 border-t border-neutral-100 bg-neutral-50 px-5 py-4 dark:border-neutral-800 dark:bg-neutral-800/40 sm:grid-cols-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-neutral-500">{{ __('app.reports.total_worked') }}</p>
                        <p class="mt-0.5 font-mono text-lg font-bold tabular-nums">{{ $report->workedFormatted() }} <span class="text-xs font-normal text-neutral-500">({{ Numbers::format($report->workedHours()) }} {{ __('app.reports.hours_suffix') }})</span></p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-neutral-500">{{ __('app.reports.total_breaks') }}</p>
                        <p class="mt-0.5 font-mono text-lg font-bold tabular-nums text-neutral-600 dark:text-neutral-300">{{ $report->breakFormatted() }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-neutral-500">{{ __('app.reports.expected_hours') }}</p>
                        <p class="mt-0.5 font-mono text-lg font-bold tabular-nums">
                            {{ $report->expectedHours !== null ? Numbers::format($report->expectedHours).' '.__('app.reports.hours_suffix') : '—' }}
                        </p>
                        @if ($report->expectedHours === null)
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.reports.no_contract') }}</p>
                        @elseif ($report->absentHours > 0)
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.reports.absence_hours', ['hours' => Numbers::trim($report->absentHours)]) }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-neutral-500">{{ __('app.reports.difference') }}</p>
                        @if ($report->differenceHours() !== null)
                            @php($diff = $report->differenceHours())
                            <p class="mt-0.5 font-mono text-lg font-bold tabular-nums {{ $diff >= 0 ? 'text-neutral-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">
                                {{ $diff >= 0 ? '+' : '' }}{{ Numbers::format($diff) }} {{ __('app.reports.hours_suffix') }}
                            </p>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $diff >= 0 ? __('app.reports.overtime') : __('app.reports.deficit') }}</p>
                        @else
                            <p class="mt-0.5 font-mono text-lg font-bold">—</p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
