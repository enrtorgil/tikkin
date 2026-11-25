@extends('layouts.app')

@section('title', __('app.absences.title').' · '.__('app.brand'))

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ __('app.absences.title') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.absences.subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-dialog-open="calendar-dialog"
                    class="inline-flex grow items-center justify-center gap-2 rounded-md px-4 py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                </svg>
                {{ __('app.absences.calendar_export') }}
            </button>
            <a href="{{ route('panel.absences.create') }}"
               class="grow rounded-md bg-neutral-900 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                {{ __('app.absences.new') }}
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <table id="absences-table" class="display w-full text-sm" style="width:100%">
            <thead>
                <tr>
                    <th>{{ __('app.absences.worker') }}</th>
                    <th>{{ __('app.absences.type') }}</th>
                    <th>{{ __('app.absences.range') }}</th>
                    <th></th>
                </tr>
            </thead>
        </table>
    </div>

    <dialog id="note-dialog" data-empty="{{ __('app.absences.no_note') }}"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <div class="p-5">
            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.absences.note') }}</h2>
            <p data-note-body class="mt-2 whitespace-pre-line break-words text-sm text-neutral-600 dark:text-neutral-300"></p>
            <div class="mt-5 flex justify-end">
                <button type="button" data-note-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.close') }}
                </button>
            </div>
        </div>
    </dialog>

    <dialog id="calendar-dialog"
            class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <form method="GET" action="{{ route('panel.absences.calendar') }}" target="_blank" class="p-5">
            <h2 class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.absences.calendar_title') }}</h2>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.absences.calendar_hint') }}</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="calendar-worker" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('app.absences.worker') }}</label>
                    <select id="calendar-worker" name="worker_id" data-searchable required
                            class="block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700">
                        @foreach ($workers as $worker)
                            <option value="{{ $worker->id }}">{{ $worker->name }}@unless ($worker->active) — {{ __('app.users.inactive') }}@endunless</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="calendar-year" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300">{{ __('app.absences.year') }}</label>
                    <select id="calendar-year" name="year" data-searchable
                            class="block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700">
                        @foreach (range(now()->year + 1, now()->year - 3) as $year)
                            <option value="{{ $year }}" @selected($year === now()->year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" data-dialog-close
                        class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.cancel') }}
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                    {{ __('app.absences.calendar_export') }}
                </button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            new window.DataTable('#absences-table', {
                serverSide: true,
                ajax: '{{ route('panel.absences.data') }}',
                order: [[2, 'desc']],
                pageLength: 25,
                columns: [
                    { data: 'worker', name: 'users.name' },
                    { data: 'type', name: 'absences.type', className: 'dt-center' },
                    { data: 'range', name: 'absences.start_date' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'dt-actions' },
                ],
            });
        });
    </script>
@endpush
