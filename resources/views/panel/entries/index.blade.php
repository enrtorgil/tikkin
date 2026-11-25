@extends('layouts.app')

@section('title', __('app.entries.title').' · '.__('app.brand'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700')
@php($labelClasses = 'mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.entries.title') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.entries.subtitle') }}</p>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800 sm:grid-cols-3">
        <div>
            <label for="filter-worker" class="{{ $labelClasses }}">{{ __('app.entries.worker') }}</label>
            <select id="filter-worker" data-searchable class="{{ $inputClasses }}">
                <option value="">{{ __('app.entries.all_workers') }}</option>
                @foreach ($workers as $worker)
                    <option value="{{ $worker->id }}">{{ $worker->name }}@unless ($worker->active) — {{ __('app.users.inactive') }}@endunless</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filter-from" class="{{ $labelClasses }}">{{ __('app.entries.from') }}</label>
            <input id="filter-from" type="date" class="{{ $inputClasses }}">
        </div>
        <div>
            <label for="filter-to" class="{{ $labelClasses }}">{{ __('app.entries.to') }}</label>
            <input id="filter-to" type="date" class="{{ $inputClasses }}">
        </div>
    </div>

    <div class="overflow-hidden rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
        <table id="entries-table" class="display w-full text-sm" style="width:100%">
            <thead>
                <tr>
                    <th>{{ __('app.entries.worker') }}</th>
                    <th>{{ __('app.entries.clock_in') }}</th>
                    <th>{{ __('app.entries.clock_out') }}</th>
                    <th>{{ __('app.entries.duration') }}</th>
                    <th>{{ __('app.entries.status') }}</th>
                    <th></th>
                </tr>
            </thead>
        </table>
    </div>

    <dialog id="edit-modal" class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-lg bg-white p-0 shadow-2xl backdrop:bg-neutral-950/50 dark:bg-neutral-900 dark:text-neutral-100">
        <form method="POST" id="edit-form" class="p-6">
            @csrf
            @method('PUT')
            <h2 class="mb-1 text-lg font-bold">{{ __('app.entries.edit_title') }}</h2>
            <p class="mb-4 text-sm text-neutral-500 dark:text-neutral-400" id="edit-worker-name"></p>

            <div class="space-y-4">
                <div>
                    <label for="edit-clock-in" class="{{ $labelClasses }}">{{ __('app.entries.clock_in') }}</label>
                    <input id="edit-clock-in" name="clock_in" type="datetime-local" required class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="edit-clock-out" class="{{ $labelClasses }}">{{ __('app.entries.clock_out') }} ({{ __('app.entries.open') }} = ∅)</label>
                    <input id="edit-clock-out" name="clock_out" type="datetime-local" class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="edit-reason" class="{{ $labelClasses }}">{{ __('app.entries.reason') }} *</label>
                    <textarea id="edit-reason" name="reason" rows="2" required minlength="5"
                              placeholder="{{ __('app.entries.reason_placeholder') }}" class="{{ $inputClasses }}"></textarea>
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.entries.reason_hint') }}</p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" data-close-modal class="text-sm text-neutral-500 hover:text-neutral-700 dark:hover:text-neutral-300">
                    {{ __('app.common.cancel') }}
                </button>
                <button type="submit"
                        class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                    {{ __('app.entries.save') }}
                </button>
            </div>
        </form>
    </dialog>

    <dialog id="delete-modal" class="m-auto w-[calc(100%_-_2rem)] max-w-md rounded-lg bg-white p-0 shadow-2xl backdrop:bg-neutral-950/50 dark:bg-neutral-900 dark:text-neutral-100">
        <form method="POST" id="delete-form" class="p-6">
            @csrf
            @method('DELETE')
            <h2 class="mb-1 text-lg font-bold text-red-600 dark:text-red-400">{{ __('app.entries.delete_title') }}</h2>
            <p class="mb-4 text-sm text-neutral-500 dark:text-neutral-400" id="delete-summary"></p>

            <div class="mb-4 rounded-md bg-amber-50 px-3 py-2.5 text-xs text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                {{ __('app.entries.delete_warning') }}
            </div>

            <div>
                <label for="delete-reason" class="{{ $labelClasses }}">{{ __('app.entries.reason') }} *</label>
                <textarea id="delete-reason" name="reason" rows="2" required minlength="5"
                          placeholder="{{ __('app.entries.reason_placeholder') }}" class="{{ $inputClasses }}"></textarea>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3">
                <button type="button" data-close-modal class="text-sm text-neutral-500 hover:text-neutral-700 dark:hover:text-neutral-300">
                    {{ __('app.common.cancel') }}
                </button>
                <button type="submit"
                        class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500">
                    {{ __('app.entries.delete') }}
                </button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Los filtros viven en la URL: así «ver en el histórico» del mapa llega
            // con el trabajador ya filtrado, y recargar no los pierde.
            const FILTROS = { worker_id: 'filter-worker', from: 'filter-from', to: 'filter-to' };
            const campo = clave => document.getElementById(FILTROS[clave]);

            const inicial = new URLSearchParams(location.search);
            Object.keys(FILTROS).forEach(clave => {
                const valor = inicial.get(clave);
                if (valor === null || valor === '') return;

                campo(clave).value = valor;
                // El select de trabajador puede ser un combobox: que repinte su etiqueta
                campo(clave).dispatchEvent(new Event('change', { bubbles: true }));
            });

            const table = new window.DataTable('#entries-table', {
                serverSide: true,
                ajax: {
                    url: '{{ route('panel.entries.data') }}',
                    data: d => {
                        d.worker_id = document.getElementById('filter-worker').value;
                        d.from = document.getElementById('filter-from').value;
                        d.to = document.getElementById('filter-to').value;
                    },
                },
                order: [[1, 'desc']],
                pageLength: 25,
                columns: [
                    { data: 'worker', name: 'users.name' },
                    { data: 'clock_in', name: 'clock_in' },
                    { data: 'clock_out', name: 'clock_out', defaultContent: '—' },
                    { data: 'duration', name: 'duration', orderable: false, searchable: false, className: 'dt-center' },
                    { data: 'badges', name: 'badges', orderable: false, searchable: false, className: 'dt-center' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'dt-actions' },
                ],
            });

            const aplicar = () => {
                const query = new URLSearchParams();
                Object.keys(FILTROS).forEach(clave => {
                    if (campo(clave).value) query.set(clave, campo(clave).value);
                });

                history.replaceState(null, '', query.toString() ? '?' + query : location.pathname);
                table.ajax.reload();
            };

            Object.keys(FILTROS).forEach(clave => campo(clave).addEventListener('change', aplicar));

            // Modales (los botones de la tabla llevan data-entry con el JSON del fichaje)
            const editModal = document.getElementById('edit-modal');
            const deleteModal = document.getElementById('delete-modal');
            const updateUrl = '{{ route('panel.entries.update', ':id') }}';
            const destroyUrl = '{{ route('panel.entries.destroy', ':id') }}';

            document.addEventListener('click', event => {
                const editButton = event.target.closest('[data-edit-entry]');
                const deleteButton = event.target.closest('[data-delete-entry]');

                if (editButton) {
                    const entry = JSON.parse(editButton.dataset.editEntry);
                    document.getElementById('edit-form').action = updateUrl.replace(':id', entry.id);
                    document.getElementById('edit-worker-name').textContent = entry.worker;
                    document.getElementById('edit-clock-in').value = entry.clock_in;
                    document.getElementById('edit-clock-out').value = entry.clock_out ?? '';
                    document.getElementById('edit-reason').value = '';
                    editModal.showModal();
                }

                if (deleteButton) {
                    const entry = JSON.parse(deleteButton.dataset.deleteEntry);
                    document.getElementById('delete-form').action = destroyUrl.replace(':id', entry.id);
                    document.getElementById('delete-summary').textContent = `${entry.worker} · ${entry.summary}`;
                    document.getElementById('delete-reason').value = '';
                    deleteModal.showModal();
                }

                if (event.target.closest('[data-close-modal]')) {
                    editModal.close();
                    deleteModal.close();
                }
            });
        });
    </script>
@endpush
