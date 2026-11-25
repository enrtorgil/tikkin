@extends('layouts.app')

@section('title', __('app.balance.title') . ' · ' . __('app.brand'))

@php
    use App\Support\HoursBalance;
    use App\Support\WorkerReport;
@endphp

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700')
@php($labelClasses = 'mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400')

@section('content')
    <div class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-x-5 gap-y-2">
            <a href="{{ route('panel.users.index') }}"
                class="inline-flex items-center gap-1 text-sm font-medium text-neutral-500 transition hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200">
                @include('partials.arrow', ['dir' => 'left'])
                {{ __('app.balance.back') }}
            </a>

            @if ($balance->hasContract())
                <a href="{{ route('panel.reports.index', ['worker_id' => $user->id, 'from' => $balance->since->format('Y-m-d'), 'to' => $balance->accrualEnd->format('Y-m-d')]) }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 transition hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                    {{ __('app.balance.view_extract') }}
                    @include('partials.arrow', ['dir' => 'right'])
                </a>
            @endif
        </div>

        <h1 class="mt-4 text-2xl font-bold tracking-tight">{{ __('app.balance.title') }} - {{ $user->name }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.balance.subtitle') }}</p>
    </div>

    @unless ($balance->hasContract())
        <div
            class="rounded-lg bg-white p-5 text-sm text-neutral-600 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:text-neutral-300 dark:ring-neutral-800">
            {{ __('app.balance.no_contract') }}
        </div>
    @else
        @php($total = $balance->total())
        @php($report = $balance->report)
        <div class="balance-split grid gap-5">
            <div class="balance-col">
                <div
                    class="rounded-lg bg-white p-6 text-center shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
                    <p class="text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400">
                        {{ __('app.balance.total') }}</p>
                    <p
                        class="mt-2 text-4xl font-bold tabular-nums {{ $total >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ HoursBalance::format($total) }}
                    </p>
                    <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400">
                        {{ __('app.reports.from') }} {{ $balance->since->format('d/m/Y') }} →
                        {{ $balance->accrualEnd->format('d/m/Y') }}
                    </p>
                    @if ($balance->opening != 0)
                        <p class="mt-1 text-[0.7rem] font-medium text-neutral-600 dark:text-neutral-300">
                            {{ __('app.balance.opening_included', ['hours' => HoursBalance::format($balance->opening)]) }}
                        </p>
                    @endif
                    <p class="mt-1 text-[0.7rem] text-neutral-500 dark:text-neutral-400">
                        {{ __('app.balance.as_of', ['date' => $balance->accrualEnd->format('d/m/Y')]) }}
                    </p>
                </div>

                <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.balance.legal_note') }}</p>

                {{-- Horas extra del año (figura legal distinta: tope 80 h) --}}
                <div
                    class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                    <span class="font-semibold">{{ __('app.balance.annual_overtime') }}:
                        {{ HoursBalance::hm($balance->annualOvertime()) }} / {{ WorkerReport::ANNUAL_OVERTIME_CAP }}:00</span>
                    <span
                        class="mt-0.5 block text-xs text-amber-700/90 dark:text-amber-300/80">{{ __('app.balance.annual_overtime_hint') }}</span>
                </div>

                {{-- Compensar con tiempo libre es una ausencia, no un ajuste --}}
                <div
                    class="balance-compensar rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
                    <h2 class="text-base font-semibold">{{ __('app.balance.compensate') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.balance.compensate_hint') }}</p>

                    <button type="button" data-dialog-open="compensate-dialog"
                        class="mt-4 w-full rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                        {{ __('app.balance.compensate_submit') }}
                    </button>
                </div>
            </div>

            <div class="balance-col">
                <div
                    class="balance-desglose rounded-lg bg-white p-2 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
                    <dl class="divide-y divide-neutral-100 text-sm dark:divide-neutral-800">
                        <div class="flex items-center justify-between px-4 py-3">
                            <dt class="text-neutral-500 dark:text-neutral-400">{{ __('app.balance.opening') }} <span
                                    class="text-neutral-500 dark:text-neutral-400">({{ $balance->since->format('d/m/Y') }})</span>
                            </dt>
                            <dd class="font-mono tabular-nums">{{ HoursBalance::format($balance->opening) }}</dd>
                        </div>
                        <div class="flex items-center justify-between px-4 py-3">
                            <dt class="text-neutral-500 dark:text-neutral-400">{{ __('app.balance.worked') }}</dt>
                            <dd class="font-mono tabular-nums">{{ $report->workedFormatted() }}</dd>
                        </div>
                        <div class="flex items-center justify-between px-4 py-3">
                            <dt class="text-neutral-500 dark:text-neutral-400">{{ __('app.balance.expected') }}</dt>
                            <dd class="font-mono tabular-nums">{{ HoursBalance::hm($report->expectedHours) }}</dd>
                        </div>
                        @if ($report->absentHours > 0)
                            <div>
                                <details data-collapse class="px-4 py-3">
                                    <summary class="flex cursor-pointer items-center justify-between gap-3">
                                        <span class="flex items-center gap-1.5 text-neutral-500 dark:text-neutral-400">
                                            {{ __('app.balance.absences') }}
                                            <svg class="collapse-chevron size-3.5" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </span>
                                        <span
                                            class="font-mono tabular-nums text-neutral-500">{{ HoursBalance::hm($report->absentHours) }}</span>
                                    </summary>

                                    <div class="mt-2 overflow-x-auto">
                                        <table class="absence-table">
                                            <tbody>
                                                @foreach ($balance->absences() as $absence)
                                                    @include('panel.users.partials.absence-line', [
                                                        'absence' => $absence,
                                                        'hours' => $balance->absenceHours($absence),
                                                    ])
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            </div>
                        @endif
                        <div class="flex items-center justify-between px-4 py-3">
                            <dt class="text-neutral-500 dark:text-neutral-400">{{ __('app.balance.period_difference') }}</dt>
                            <dd
                                class="font-mono tabular-nums font-semibold {{ $balance->periodDifference() >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ HoursBalance::format($balance->periodDifference()) }}</dd>
                        </div>
                        {{-- Compensaciones: no son un ajuste guardado, salen de las ausencias de compensación --}}
                        @if ($balance->compensationHours() > 0)
                            <div class="flex items-center justify-between px-4 py-3">
                                <dt class="text-neutral-500 dark:text-neutral-400">
                                    {{ __('app.balance.compensations') }}
                                    <button type="button" data-dialog-open="compensations-dialog"
                                        class="ml-1 text-xs text-brand-600 transition hover:text-brand-500 dark:text-brand-400 dark:hover:text-brand-300">{{ __('app.balance.compensations_link') }}</button>
                                </dt>
                                <dd class="font-mono tabular-nums text-red-600 dark:text-red-400">
                                    {{ HoursBalance::format(-$balance->compensationHours()) }}</dd>
                            </div>
                        @endif
                        @if ($balance->adjustments->isNotEmpty())
                            <div class="flex items-center justify-between px-4 py-3">
                                <dt class="text-neutral-500 dark:text-neutral-400">{{ __('app.balance.adjustments_total') }}
                                </dt>
                                <dd
                                    class="font-mono tabular-nums {{ $balance->adjustmentsTotal() >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ HoursBalance::format($balance->adjustmentsTotal()) }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between px-4 py-3">
                            <dt class="font-medium text-neutral-700 dark:text-neutral-200">{{ __('app.balance.total') }}</dt>
                            <dd
                                class="font-mono tabular-nums font-bold {{ $total >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ HoursBalance::format($total) }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="balance-ajustes rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
                    <h2 class="text-base font-semibold">{{ __('app.balance.adjustments') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.balance.adjustments_hint') }}</p>

                    <button type="button" data-dialog-open="adjustment-dialog"
                        class="mt-4 w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                        {{ __('app.balance.add_adjustment') }}
                    </button>

                    @if ($balance->adjustments->isEmpty())
                        <p
                            class="mt-5 border-t border-neutral-100 py-3 text-sm text-neutral-500 dark:border-neutral-800 dark:text-neutral-400">
                            {{ __('app.balance.no_adjustments') }}</p>
                    @else
                        <details data-collapse
                            class="mt-5 border-t border-neutral-100 pt-3 text-sm dark:border-neutral-800">
                            <summary class="flex cursor-pointer items-center justify-between gap-3">
                                <span class="flex items-center gap-1.5 text-neutral-500 dark:text-neutral-400">
                                    {{ __('app.balance.adjustments_list') }}
                                    <svg class="collapse-chevron size-3.5" fill="none" viewBox="0 0 24 24"
                                        stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </span>
                                <span
                                    class="font-mono tabular-nums {{ $balance->adjustmentsTotal() >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ HoursBalance::format($balance->adjustmentsTotal()) }}</span>
                            </summary>

                        @foreach ($balance->adjustments->sortByDesc('date') as $adj)
                            <div
                                class="flex items-center justify-between gap-3 border-t border-neutral-100 py-2.5 text-sm dark:border-neutral-800">
                                <div class="min-w-0">
                                    <span
                                        class="font-mono tabular-nums {{ $adj->hours >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ HoursBalance::format((float) $adj->hours) }}</span>
                                    <span
                                        class="ml-2 text-neutral-500 dark:text-neutral-400">{{ $adj->date->format('d/m/Y') }}</span>
                                    <span
                                        class="ml-2 rounded bg-neutral-100 px-1.5 py-0.5 text-xs text-neutral-600 dark:bg-white/10 dark:text-neutral-300">{{ __('app.balance.kinds.' . $adj->kind) }}</span>
                                    @if ($adj->reason)
                                        <span class="ml-2 text-neutral-500 dark:text-neutral-400">— {{ $adj->reason }}</span>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('panel.users.adjustments.destroy', [$user, $adj]) }}"
                                    data-confirm="{{ __('app.balance.confirm_delete_adjustment') }}"
                                    data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="shrink-0 text-neutral-500 dark:text-neutral-400 transition hover:text-red-600 dark:hover:text-red-400"
                                        aria-label="{{ __('app.absences.delete') }}">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                            stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                        </details>
                    @endif
                </div>
            </div>
        </div>

        <dialog id="compensations-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
            <div class="p-5">
                <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.balance.compensations_title') }}
                </h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    {{ __('app.balance.compensations_modal_hint', ['from' => $balance->since->format('d/m/Y'), 'to' => $balance->accrualEnd->format('d/m/Y')]) }}
                </p>

                <div class="mt-4 max-h-72 overflow-x-auto overflow-y-auto">
                    <table class="absence-table">
                        <tbody>
                            @foreach ($balance->compensations() as $absence)
                                @include('panel.users.partials.absence-line', [
                                    'absence' => $absence,
                                    'hours' => $balance->absenceHours($absence),
                                    'showType' => false,
                                ])
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div
                    class="mt-3 flex items-center justify-between border-t border-neutral-200 pt-3 text-sm font-medium dark:border-neutral-800">
                    <span>{{ __('app.balance.compensations_total') }}</span>
                    <span
                        class="font-mono tabular-nums text-red-600 dark:text-red-400">{{ HoursBalance::format(-$balance->compensationHours()) }}</span>
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="button" data-dialog-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                        {{ __('app.common.close') }}
                    </button>
                </div>
            </div>
        </dialog>

        <dialog id="adjustment-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
            <form method="POST" action="{{ route('panel.users.adjustments.store', $user) }}" class="p-5">
                @csrf
                <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.balance.adjustments') }}</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.balance.adjustment_modal_hint') }}
                </p>

                <div class="adjustments-grid mt-4 grid gap-3">
                    <div>
                        <label for="adj-date" class="{{ $labelClasses }}">{{ __('app.balance.adjustment_date') }}</label>
                        <input id="adj-date" type="date" name="date"
                            value="{{ old('date', now()->format('Y-m-d')) }}" required class="{{ $inputClasses }}">
                    </div>
                    <div>
                        <label for="adj-hours" class="{{ $labelClasses }}">{{ __('app.balance.adjustment_hours') }}</label>
                        <input id="adj-hours" type="number" step="0.25" name="hours" value="{{ old('hours') }}"
                            placeholder="-1" required class="{{ $inputClasses }}">
                    </div>
                    <div class="adjustments-wide">
                        <label for="adj-kind" class="{{ $labelClasses }}">{{ __('app.balance.adjustment_kind') }}</label>
                        <select id="adj-kind" name="kind" data-searchable class="{{ $inputClasses }}">
                            {{-- Compensar con tiempo libre no está: eso es una ausencia, no un ajuste --}}
                            @foreach (\App\Models\HoursAdjustment::KINDS as $kind)
                                <option value="{{ $kind }}" @selected(old('kind') === $kind)>
                                    {{ __('app.balance.kinds.' . $kind) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adjustments-wide">
                        <label for="adj-reason"
                            class="{{ $labelClasses }}">{{ __('app.balance.adjustment_reason') }}</label>
                        <input id="adj-reason" type="text" name="reason" value="{{ old('reason') }}" maxlength="255"
                            class="{{ $inputClasses }}">
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" data-dialog-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                        {{ __('app.common.cancel') }}
                    </button>
                    <button type="submit"
                        class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                        {{ __('app.balance.save_adjustment') }}
                    </button>
                </div>
            </form>
        </dialog>

        <dialog id="compensate-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
            <form method="POST" action="{{ route('panel.users.compensations.store', $user) }}" class="p-5">
                @csrf
                <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.balance.compensate') }}</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.balance.compensate_note') }}</p>

                <div class="compensation-grid mt-4 grid gap-3">
                    <div>
                        <label for="comp-from" class="{{ $labelClasses }}">{{ __('app.absences.from') }}</label>
                        <input id="comp-from" type="date" name="start_date"
                            value="{{ old('start_date', now()->format('Y-m-d')) }}" required class="{{ $inputClasses }}">
                    </div>
                    <div>
                        <label for="comp-to" class="{{ $labelClasses }}">{{ __('app.absences.to') }}</label>
                        <input id="comp-to" type="date" name="end_date" value="{{ old('end_date') }}"
                            class="{{ $inputClasses }}">
                    </div>
                    <div>
                        <label for="comp-start" class="{{ $labelClasses }}">{{ __('app.absences.start_time') }}</label>
                        <input id="comp-start" type="time" name="start_time" value="{{ old('start_time') }}"
                            class="{{ $inputClasses }}">
                    </div>
                    <div>
                        <label for="comp-end" class="{{ $labelClasses }}">{{ __('app.absences.end_time') }}</label>
                        <input id="comp-end" type="time" name="end_time" value="{{ old('end_time') }}"
                            class="{{ $inputClasses }}">
                    </div>
                    <div class="compensation-wide">
                        <label for="comp-note" class="{{ $labelClasses }}">{{ __('app.absences.note') }}</label>
                        <input id="comp-note" type="text" name="note" value="{{ old('note') }}" maxlength="255"
                            class="{{ $inputClasses }}">
                    </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" data-dialog-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                        {{ __('app.common.cancel') }}
                    </button>
                    <button type="submit"
                        class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                        {{ __('app.balance.compensate_submit') }}
                    </button>
                </div>
            </form>
        </dialog>

        @php($failed = $errors->hasAny(['start_date', 'end_date', 'start_time', 'end_time', 'note', 'user_id', 'type', 'subtype']) ? 'compensate-dialog' : ($errors->hasAny(['date', 'hours', 'kind', 'reason']) ? 'adjustment-dialog' : null))

        @if ($failed)
            @push('scripts')
                <script>
                    document.getElementById('{{ $failed }}')?.showModal();
                </script>
            @endpush
        @endif

    @endunless
@endsection
