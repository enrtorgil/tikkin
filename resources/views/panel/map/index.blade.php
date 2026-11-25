@extends('layouts.app')

@section('title', __('app.map.title'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-sm text-neutral-900 ring-1 ring-inset ring-neutral-300 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-brand-500/60 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700')
@php($labelClasses = 'mb-1 block text-xs font-medium uppercase tracking-wide text-neutral-500 dark:text-neutral-400')

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/MarkerCluster.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/MarkerCluster.Default.css') }}">
@endpush

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('app.map.title') }}</h1>
        <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.map.subtitle') }}</p>
    </div>

    @unless ($geolocationEnabled)
        <div class="mb-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
            {{ __('app.map.feature_off') }}
        </div>
    @endunless

    <form data-map-filters class="mb-5 grid grid-cols-1 items-end gap-3 rounded-lg bg-white p-4 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="map-worker" class="{{ $labelClasses }}">{{ __('app.map.worker') }}</label>
            <select id="map-worker" name="worker_id" data-searchable class="{{ $inputClasses }}">
                <option value="">{{ __('app.map.all_workers') }}</option>
                @foreach ($workers as $worker)
                    <option value="{{ $worker->id }}">{{ $worker->name }}@unless ($worker->active) — {{ __('app.users.inactive') }}@endunless</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="map-type" class="{{ $labelClasses }}">{{ __('app.map.type') }}</label>
            {{-- data-searchable sin necesitar buscador: el desplegable nativo no se estila --}}
            <select id="map-type" name="type" data-searchable class="{{ $inputClasses }}">
                <option value="">{{ __('app.map.all_types') }}</option>
                <option value="in" data-dot="#16a34a">{{ __('app.map.type_in') }}</option>
                <option value="out" data-dot="#dc2626">{{ __('app.map.type_out') }}</option>
            </select>
        </div>
        <div>
            <label for="map-from" class="{{ $labelClasses }}">{{ __('app.reports.from') }}</label>
            <input id="map-from" name="from" type="date" value="{{ now()->startOfMonth()->format('Y-m-d') }}" class="{{ $inputClasses }}">
        </div>
        <div>
            <label for="map-to" class="{{ $labelClasses }}">{{ __('app.reports.to') }}</label>
            <input id="map-to" name="to" type="date" value="{{ now()->format('Y-m-d') }}" class="{{ $inputClasses }}">
        </div>
    </form>

    <div class="map-split grid gap-5">
        <div id="fichajes-map" class="h-[32rem] overflow-hidden rounded-lg ring-1 ring-neutral-200 dark:ring-neutral-800 lg:h-[38rem]"></div>

        <aside class="map-panel flex flex-col overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800">
            <header class="flex items-stretch justify-between border-b border-neutral-100 dark:border-neutral-800">
                <div class="min-w-0 px-4 py-3">
                    <p class="text-sm font-semibold">{{ __('app.map.total') }}</p>
                    <p data-map-range class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">—</p>
                </div>
                <span data-map-count class="flex min-w-16 items-center justify-center bg-brand-600 px-4 text-xl font-bold tabular-nums text-white">0</span>
            </header>

            <p data-map-capped class="hidden border-b border-amber-100 bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                {{ __('app.map.capped') }}
            </p>

            <div class="min-h-0 flex-1 overflow-y-auto overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="map-thead text-left text-xs uppercase tracking-wide text-neutral-500 dark:text-neutral-400">
                        <tr>
                            <th class="px-3 py-2 font-medium">{{ __('app.incidents.date') }}</th>
                            <th class="px-3 py-2 font-medium">{{ __('app.map.worker') }}</th>
                            <th class="px-2 py-2 text-center font-medium">{{ __('app.map.type') }}</th>
                        </tr>
                    </thead>
                    <tbody data-map-rows class="divide-y divide-neutral-100 dark:divide-neutral-800"></tbody>
                </table>
                <p data-map-empty class="hidden px-4 py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.map.empty') }}</p>
            </div>
        </aside>
    </div>

    <div data-nogps-modal class="fixed inset-0 z-[1300] hidden items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
        <div class="w-full max-w-sm rounded-xl bg-white p-6 text-center shadow-2xl dark:bg-neutral-900">
            <span class="mx-auto mb-3 grid size-12 place-items-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 19.5 19.5 4.5M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5"/>
                </svg>
            </span>
            <h2 class="text-base font-semibold">{{ __('app.map.no_coords_title') }}</h2>
            <p class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.map.no_coords_body') }}</p>
            <button type="button" data-nogps-close
                    class="mt-5 w-full rounded-md bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                {{ __('app.common.understood') }}
            </button>
        </div>
    </div>

    {{-- Sin capturar clics: el mapa se sigue usando con la ficha abierta --}}
    <div data-worker-modal class="pointer-events-none fixed inset-0 z-[1300] hidden items-center justify-center p-4">
        <div class="map-card pointer-events-auto w-full max-w-md overflow-y-auto rounded-xl bg-white dark:bg-neutral-900">
            <header class="flex items-start justify-between gap-3 border-b border-neutral-100 px-5 py-4 dark:border-neutral-800">
                <div class="min-w-0">
                    <h2 data-worker-name class="truncate text-base font-semibold"></h2>
                    <p data-worker-nif class="mt-0.5 truncate text-xs text-neutral-500 dark:text-neutral-400"></p>
                </div>
                <button type="button" data-worker-close aria-label="{{ __('app.absences.delete') }}"
                        class="shrink-0 rounded-md p-1 text-neutral-500 dark:text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700 dark:hover:bg-white/5 dark:hover:text-neutral-200">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </header>

            <p data-worker-event class="map-event hidden border-b border-brand-200 bg-brand-50 px-5 py-2.5 text-sm font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-300"></p>

            <div class="grid grid-cols-3 divide-x divide-neutral-100 border-b border-neutral-100 text-center dark:divide-neutral-800 dark:border-neutral-800">
                <div class="px-3 py-3">
                    <p data-worker-entries class="text-lg font-bold tabular-nums">—</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.map.stat_entries') }}</p>
                </div>
                <div class="px-3 py-3">
                    <p data-worker-days class="text-lg font-bold tabular-nums">—</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.map.stat_days') }}</p>
                </div>
                <div class="px-3 py-3">
                    <p data-worker-worked class="text-lg font-bold tabular-nums">—</p>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.map.stat_worked') }}</p>
                </div>
            </div>

            <div class="max-h-64 overflow-y-auto px-5 py-3">
                <p class="mb-2 flex flex-wrap items-baseline gap-x-2 text-xs font-semibold uppercase tracking-wide text-neutral-500 dark:text-neutral-400">
                    {{ __('app.map.recent') }}
                    <span data-worker-range class="font-normal tabular-nums"></span>
                </p>
                <ul data-worker-recent class="divide-y divide-neutral-100 text-sm dark:divide-neutral-800"></ul>
            </div>

            <footer class="border-t border-neutral-100 px-5 py-3 dark:border-neutral-800">
                <a data-worker-link href="#"
                   class="inline-flex items-center gap-1 text-sm font-medium text-brand-600 transition hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                    {{ __('app.map.view_in_list') }}
                    @include('partials.arrow', ['dir' => 'right'])
                </a>
            </footer>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- En una variable y no inline: @json(...) con un array multilínea no compila. --}}
    @php($mapI18n = [
        'in' => __('app.map.type_in'),
        'out' => __('app.map.type_out'),
        'loading' => __('app.map.loading'),
        'no_coords' => __('app.map.no_coords'),
        'open' => __('app.clock.open_badge'),
    ])
    <script defer src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script defer src="{{ asset('vendor/leaflet/markercluster.js') }}"></script>
    <script>
        window.addEventListener('load', function () {
            if (typeof L === 'undefined') return;

            const i18n = @json($mapI18n);
            const entriesUrl = @json(route('panel.entries.index'));
            const workerUrl = @json(route('panel.map.worker', ['user' => '__ID__']));
            const dataUrl = @json(route('panel.map.data'));

            const map = L.map('fichajes-map', { center: [39.4699, -0.3763], zoom: 12 });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
                subdomains: 'abc',
                maxZoom: 19,
            }).addTo(map);

            const cluster = L.markerClusterGroup({ maxClusterRadius: 45 });
            map.addLayer(cluster);

            const form = document.querySelector('[data-map-filters]');
            const rows = document.querySelector('[data-map-rows]');
            const empty = document.querySelector('[data-map-empty]');
            const count = document.querySelector('[data-map-count]');
            const range = document.querySelector('[data-map-range]');
            const capped = document.querySelector('[data-map-capped]');
            const markers = {};

            const escape = value => String(value ?? '').replace(/[&<>"']/g,
                c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            const icon = type => L.divIcon({
                className: '',
                html: '<span style="display:block;width:14px;height:14px;border-radius:9999px;border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.25);background:'
                    + (type === 'in' ? '#16a34a' : '#dc2626') + '"></span>',
                iconSize: [14, 14],
                iconAnchor: [7, 7],
                popupAnchor: [0, -8],
            });

            const noGps = document.querySelector('[data-nogps-modal]');
            const closeNoGps = () => noGps.classList.replace('flex', 'hidden');

            noGps.addEventListener('click', event => { if (event.target === noGps) closeNoGps(); });
            noGps.querySelector('[data-nogps-close]').addEventListener('click', closeNoGps);

            const modal = document.querySelector('[data-worker-modal]');
            const closeModal = () => modal.classList.replace('flex', 'hidden');

            modal.querySelector('[data-worker-close]').addEventListener('click', closeModal);

            const card = modal.querySelector('.map-card');
            const handle = card.querySelector('header');
            let drag = null;
            let offset = { x: 0, y: 0 };

            handle.addEventListener('pointerdown', event => {
                if (event.button !== 0 || event.target.closest('button')) return;
                const rect = card.getBoundingClientRect();
                drag = {
                    x: event.clientX - offset.x,
                    y: event.clientY - offset.y,
                    left: rect.left - offset.x,
                    top: rect.top - offset.y,
                    width: rect.width,
                    height: rect.height,
                };
                handle.setPointerCapture(event.pointerId);
                card.classList.add('is-dragging');
            });

            handle.addEventListener('pointermove', event => {
                if (! drag) return;
                offset = {
                    x: Math.min(Math.max(event.clientX - drag.x, -drag.left), innerWidth - drag.left - drag.width),
                    y: Math.min(Math.max(event.clientY - drag.y, -drag.top), innerHeight - drag.top - drag.height),
                };
                card.style.transform = `translate(${offset.x}px, ${offset.y}px)`;
            });

            const stopDrag = () => {
                drag = null;
                card.classList.remove('is-dragging');
            };
            handle.addEventListener('pointerup', stopDrag);
            handle.addEventListener('pointercancel', stopDrag);
            document.addEventListener('keydown', event => {
                if (event.key !== 'Escape') return;
                closeModal();
                closeNoGps();
            });

            function openWorker(userId, event) {
                const params = new URLSearchParams({ from: form.from.value, to: form.to.value });

                modal.classList.replace('hidden', 'flex');

                const line = modal.querySelector('[data-worker-event]');
                line.textContent = event ? event.at_label + ' - ' + i18n[event.type] : '';
                line.classList.toggle('hidden', ! event);

                modal.querySelector('[data-worker-recent]').innerHTML =
                    '<li class="py-3 text-center text-neutral-500 dark:text-neutral-400">' + escape(i18n.loading) + '</li>';

                fetch(workerUrl.replace('__ID__', userId) + '?' + params)
                    .then(response => response.json())
                    .then(data => {
                        modal.querySelector('[data-worker-name]').textContent = data.name;
                        modal.querySelector('[data-worker-nif]').textContent = data.nif ?? '';
                        modal.querySelector('[data-worker-range]').textContent = '(' + data.range + ')';
                        modal.querySelector('[data-worker-entries]').textContent = data.entries_count;
                        modal.querySelector('[data-worker-days]').textContent = data.days;
                        modal.querySelector('[data-worker-worked]').textContent = data.worked;
                        modal.querySelector('[data-worker-link]').href =
                            entriesUrl + '?worker_id=' + userId + '&from=' + form.from.value + '&to=' + form.to.value;

                        modal.querySelector('[data-worker-recent]').innerHTML = data.recent.map(item =>
                            '<li class="flex items-center justify-between gap-3 py-2">'
                            + '<span class="text-neutral-500 dark:text-neutral-400">' + escape(item.date) + '</span>'
                            + '<span class="font-mono tabular-nums">' + escape(item.in) + ' – '
                            + escape(item.out ?? i18n.open) + '</span>'
                            + '</li>'
                        ).join('') || '<li class="py-3 text-center text-neutral-500 dark:text-neutral-400">—</li>';
                    });
            }

            function load() {
                rows.innerHTML = '<tr><td colspan="3" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">'
                    + escape(i18n.loading) + '</td></tr>';
                empty.classList.add('hidden');
                capped.classList.add('hidden');

                const params = new URLSearchParams(new FormData(form));

                fetch(dataUrl + '?' + params)
                    .then(response => response.json())
                    .then(data => {
                        cluster.clearLayers();
                        Object.keys(markers).forEach(key => delete markers[key]);

                        count.textContent = data.total;
                        range.textContent = data.from + ' – ' + data.to;
                        capped.classList.toggle('hidden', ! data.capped);

                        if (! data.events.length) {
                            rows.innerHTML = '';
                            empty.classList.remove('hidden');
                            return;
                        }

                        const bounds = [];

                        rows.innerHTML = data.events.map(event => {
                            const located = event.latitude !== null && event.longitude !== null;

                            if (located) {
                                const marker = L.marker([event.latitude, event.longitude], { icon: icon(event.type) });
                                marker.on('click', () => openWorker(event.user_id, event));
                                markers[event.id] = { marker, event };
                                cluster.addLayer(marker);
                                bounds.push([event.latitude, event.longitude]);
                            }

                            return '<tr data-event="' + escape(event.id) + '"'
                                + ' class="cursor-pointer transition hover:bg-neutral-50 dark:hover:bg-white/5'
                                + (located ? '' : ' opacity-50') + '">'
                                + '<td class="px-3 py-2 whitespace-nowrap tabular-nums">'
                                + '<span class="block">' + escape(event.at_date) + '</span>'
                                + '<span class="block text-xs text-neutral-500 dark:text-neutral-400">' + escape(event.at_time) + '</span>'
                                + '</td>'
                                + '<td class="px-3 py-2">' + escape(event.worker) + '</td>'
                                + '<td class="px-2 py-2 text-center"><span class="inline-block size-2.5 rounded-full" style="background:'
                                + (event.type === 'in' ? '#16a34a' : '#dc2626') + '" title="'
                                + escape(located ? i18n[event.type] : i18n.no_coords) + '"></span></td>'
                                + '</tr>';
                        }).join('');

                        if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
                    });
            }

            // Bocadillo suelto y no `bindPopup`: se abriría también al pinchar el marcador
            rows.addEventListener('click', clickEvent => {
                const row = clickEvent.target.closest('[data-event]');
                if (! row) return;

                const entry = markers[row.dataset.event];

                if (entry) {
                    closeModal();
                    cluster.zoomToShowLayer(entry.marker, () => L.popup({ offset: [0, -8] })
                        .setLatLng(entry.marker.getLatLng())
                        .setContent('<strong>' + escape(entry.event.worker) + '</strong><br>'
                            + escape(entry.event.at_label) + ' - ' + escape(i18n[entry.event.type]))
                        .openOn(map));

                    return;
                }

                noGps.classList.replace('hidden', 'flex');
            });

            // Los filtros viven en la URL: recargar no los pierde
            const FILTROS = ['worker_id', 'type', 'from', 'to'];

            const inicial = new URLSearchParams(location.search);
            FILTROS.forEach(nombre => {
                const campo = form.elements[nombre];
                const valor = inicial.get(nombre);
                if (! campo || ! valor) return;

                campo.value = valor;
                // Sin `bubbles`: repinta el combobox sin disparar el load() del formulario
                campo.dispatchEvent(new Event('change'));
            });

            form.addEventListener('change', () => {
                const query = new URLSearchParams();
                FILTROS.forEach(nombre => {
                    if (form.elements[nombre]?.value) query.set(nombre, form.elements[nombre].value);
                });

                history.replaceState(null, '', query.toString() ? '?' + query : location.pathname);
                load();
            });

            load();
        });
    </script>
@endpush
