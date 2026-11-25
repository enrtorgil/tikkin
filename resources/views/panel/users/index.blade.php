@extends('layouts.app')

@section('title', __('app.users.title').' · '.__('app.brand'))

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">{{ __('app.users.title') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.users.subtitle') }}</p>
        </div>
        <a href="{{ route('panel.users.create') }}"
           class="rounded-md bg-neutral-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
            {{ __('app.users.new') }}
        </a>
    </div>


    <div class="overflow-hidden rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <table id="users-table" class="display w-full text-sm" style="width:100%">
            <thead>
                <tr>
                    <th>{{ __('app.users.name') }}</th>
                    <th>{{ __('app.users.nif') }}</th>
                    <th>{{ __('app.users.email') }}</th>
                    <th>{{ __('app.users.role') }}</th>
                    <th>{{ __('app.users.contract') }}</th>
                    <th>{{ __('app.users.active') }}</th>
                    <th></th>
                </tr>
            </thead>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            new window.DataTable('#users-table', {
                serverSide: true,
                ajax: '{{ route('panel.users.data') }}',
                order: [[0, 'asc']],
                pageLength: 25,
                columns: [
                    { data: 'name', name: 'name' },
                    { data: 'nif', name: 'nif', defaultContent: '—' },
                    { data: 'email', name: 'email', defaultContent: '—' },
                    { data: 'role', name: 'role' },
                    { data: 'contract', name: 'contract', orderable: false, searchable: false },
                    { data: 'active', name: 'active', searchable: false, className: 'dt-center' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'dt-actions' },
                ],
            });
        });
    </script>
@endpush
