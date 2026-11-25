@extends('layouts.app')

@section('title', __('app.access_logs.title').' · '.__('app.brand'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700')
@php($labelClasses = 'mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.access_logs.title') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.access_logs.subtitle') }}</p>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="filter-user" class="{{ $labelClasses }}">{{ __('app.access_logs.user') }}</label>
            <select id="filter-user" data-searchable class="{{ $inputClasses }}">
                <option value="">{{ __('app.access_logs.all_users') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}@unless ($user->active) — {{ __('app.users.inactive') }}@endunless</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-event" class="{{ $labelClasses }}">{{ __('app.access_logs.event') }}</label>
            <select id="filter-event" data-searchable class="{{ $inputClasses }}">
                <option value="">{{ __('app.access_logs.all_events') }}</option>
                @foreach (\App\Models\AccessLog::EVENTS as $event)
                    <option value="{{ $event }}">{{ __('app.access_logs.events.'.$event) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-from" class="{{ $labelClasses }}">{{ __('app.access_logs.from') }}</label>
            <input id="filter-from" type="date" class="{{ $inputClasses }}">
        </div>
        <div>
            <label for="filter-to" class="{{ $labelClasses }}">{{ __('app.access_logs.to') }}</label>
            <input id="filter-to" type="date" class="{{ $inputClasses }}">
        </div>
    </div>

    <div class="overflow-hidden rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <table id="access-logs-table" class="display w-full text-sm" style="width:100%">
            <thead>
                <tr>
                    <th>{{ __('app.access_logs.date') }}</th>
                    <th>{{ __('app.access_logs.user') }}</th>
                    <th>{{ __('app.access_logs.event') }}</th>
                    <th>{{ __('app.access_logs.ip') }}</th>
                    <th>{{ __('app.access_logs.device') }}</th>
                </tr>
            </thead>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Los filtros viven en la URL: así sobreviven a recargar y el enlace se
            // puede pasar a alguien tal cual.
            const FILTROS = { user_id: 'filter-user', event: 'filter-event', from: 'filter-from', to: 'filter-to' };
            const campo = clave => document.getElementById(FILTROS[clave]);

            const inicial = new URLSearchParams(location.search);
            Object.keys(FILTROS).forEach(clave => {
                const valor = inicial.get(clave);
                if (valor === null) return;
                campo(clave).value = valor;
                // El select buscable dibuja su propio botón: hay que avisarle
                campo(clave).dispatchEvent(new Event('change', { bubbles: true }));
            });

            const table = new window.DataTable('#access-logs-table', {
                serverSide: true,
                ajax: {
                    url: '{{ route('panel.access-logs.data') }}',
                    data: d => Object.keys(FILTROS).forEach(clave => (d[clave] = campo(clave).value)),
                },
                order: [[0, 'desc']],
                pageLength: 25,
                columns: [
                    { data: 'created_at', name: 'created_at' },
                    { data: 'who', name: 'who' },
                    { data: 'event_label', name: 'event', className: 'dt-center' },
                    { data: 'ip', name: 'ip' },
                    { data: 'device', name: 'user_agent' },
                ],
            });

            const aplicar = () => {
                const params = new URLSearchParams();
                Object.keys(FILTROS).forEach(clave => {
                    if (campo(clave).value) params.set(clave, campo(clave).value);
                });
                const query = params.toString();
                history.replaceState(null, '', query ? '?' + query : location.pathname);
                table.ajax.reload();
            };

            Object.keys(FILTROS).forEach(clave => campo(clave).addEventListener('change', aplicar));
        });
    </script>
@endpush
