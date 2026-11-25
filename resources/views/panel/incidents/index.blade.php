@extends('layouts.app')

@section('title', __('app.incidents.title') . ' · ' . __('app.brand'))

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.incidents.title') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.incidents.subtitle') }}</p>
    </div>

    @if ($pendingCount > 0)
        <div
            class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
            {{ trans_choice('app.incidents.pending_notice', $pendingCount, ['count' => $pendingCount]) }}
        </div>
    @endif

    <div
        class="overflow-hidden rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <table id="incidents-table" class="display w-full text-sm" style="width:100%">
            <thead>
                <tr>
                    <th>{{ __('app.incidents.date') }}</th>
                    <th>{{ __('app.incidents.worker') }}</th>
                    <th>{{ __('app.incidents.author') }}</th>
                    <th>{{ __('app.incidents.action') }}</th>
                    <th>{{ __('app.incidents.status') }}</th>
                    <th>{{ __('app.incidents.before') }}</th>
                    <th>{{ __('app.incidents.after') }}</th>
                    <th></th>
                </tr>
            </thead>
        </table>
    </div>

    <dialog id="note-dialog" data-empty="{{ __('app.incidents.none') }}"
        class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
        <div class="p-5">
            <h2 data-note-title class="text-lg font-semibold text-neutral-900 dark:text-white">
                {{ __('app.incidents.reason') }}</h2>
            <p data-note-body class="mt-2 whitespace-pre-line break-words text-sm text-neutral-600 dark:text-neutral-300">
            </p>
            <div class="mt-5 flex justify-end">
                <button type="button" data-note-close
                    class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                    {{ __('app.common.close') }}
                </button>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            new window.DataTable('#incidents-table', {
                serverSide: true,
                ajax: '{{ route('panel.incidents.data') }}',
                order: [
                    [0, 'desc']
                ],
                pageLength: 25,
                columns: [{
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'worker',
                        name: 'workers.name'
                    },
                    {
                        data: 'author',
                        name: 'authors.name'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        className: 'dt-center'
                    },
                    {
                        data: 'status',
                        name: 'status',
                        className: 'dt-center'
                    },
                    {
                        data: 'before',
                        name: 'before',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'after',
                        name: 'after',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'actions',
                        name: 'actions',
                        orderable: false,
                        searchable: false,
                        className: 'dt-actions'
                    },
                ],
            });
        });
    </script>
@endpush
