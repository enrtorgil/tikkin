@php($isEdit = $absence->exists)
@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700 dark:placeholder:text-neutral-500')
@php($labelClasses = 'mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300')
@php($cardClasses = 'rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800')

<div class="{{ $cardClasses }}">
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/30">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="sm:col-span-2 lg:col-span-3">
            <label for="user_id" class="{{ $labelClasses }}">{{ __('app.absences.worker') }}</label>
            <select id="user_id" name="user_id" data-searchable class="{{ $inputClasses }}">
                @unless ($absence->exists)
                    <option value="">{{ __('app.absences.all_company') }}</option>
                @endunless
                @foreach ($workers as $worker)
                    <option value="{{ $worker->id }}" @selected((string) old('user_id', $absence->user_id) === (string) $worker->id)>{{ $worker->name }}</option>
                @endforeach
            </select>
            @unless ($absence->exists)
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.absences.worker_hint') }}</p>
            @endunless
        </div>

        @php($currentType = old('type', $absence->type ?? \App\Models\Absence::TYPE_VACATION))
        @php($currentStart = old('start_date', optional($absence->start_date)->format('Y-m-d')))
        @php($currentEnd = old('end_date', optional($absence->end_date)->format('Y-m-d')))
        @php($showHours = \App\Models\Absence::allowsHours($currentType) && $currentStart && (blank($currentEnd) || $currentEnd === $currentStart))
        <div>
            <label for="type" class="{{ $labelClasses }}">{{ __('app.absences.type') }}</label>
            <select id="type" name="type" data-searchable class="{{ $inputClasses }}">
                @foreach (\App\Models\Absence::TYPES as $type)
                    <option value="{{ $type }}" @selected($currentType === $type)>{{ __('app.absences.types.'.$type) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="subtype" class="{{ $labelClasses }}">{{ __('app.absences.subtype') }}</label>
            <select id="subtype" name="subtype" data-searchable class="{{ $inputClasses }}">
                @foreach (\App\Models\Absence::subtypesFor($currentType) as $subtype)
                    <option value="{{ $subtype }}" @selected(old('subtype', $absence->subtype) === $subtype)>{{ __('app.absences.subtypes.'.$subtype) }}</option>
                @endforeach
            </select>
        </div>

        <p data-compensation-hint
           @class([
               'rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200 sm:col-span-2 lg:col-span-3 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30',
               'hidden' => old('subtype', $absence->subtype) !== \App\Models\Absence::SUBTYPE_COMPENSATION,
           ])>{{ __('app.absences.compensation_hint') }}</p>

        <div>
            <label for="start_date" class="{{ $labelClasses }}">{{ __('app.absences.from') }}</label>
            <input id="start_date" name="start_date" type="date" required
                   value="{{ old('start_date', optional($absence->start_date)->format('Y-m-d')) }}" class="{{ $inputClasses }}">
        </div>
        <div>
            <label for="end_date" class="{{ $labelClasses }}">{{ __('app.absences.to') }} <span class="font-normal text-neutral-500 dark:text-neutral-400">- {{ __('app.absences.same_day_hint') }}</span></label>
            <input id="end_date" name="end_date" type="date"
                   value="{{ old('end_date', optional($absence->end_date)->format('Y-m-d')) }}" class="{{ $inputClasses }}">
        </div>

        <div data-hours-field @class(['hidden' => ! $showHours])>
            <label for="start_time" class="{{ $labelClasses }}">{{ __('app.absences.start_time') }}</label>
            <input id="start_time" name="start_time" type="time"
                   value="{{ old('start_time', $absence->start_time ? substr($absence->start_time, 0, 5) : null) }}" class="{{ $inputClasses }}">
        </div>
        <div data-hours-field @class(['hidden' => ! $showHours])>
            <label for="end_time" class="{{ $labelClasses }}">{{ __('app.absences.end_time') }}</label>
            <input id="end_time" name="end_time" type="time"
                   value="{{ old('end_time', $absence->end_time ? substr($absence->end_time, 0, 5) : null) }}" class="{{ $inputClasses }}">
        </div>
        <p data-hours-field @class(['-mt-2 text-xs text-neutral-500 dark:text-neutral-400 sm:col-span-2 lg:col-span-3', 'hidden' => ! $showHours])>{{ __('app.absences.hours_hint') }}</p>

        <div class="sm:col-span-2 lg:col-span-3">
            <label for="note" class="{{ $labelClasses }}">{{ __('app.absences.note') }}</label>
            <input id="note" name="note" type="text" maxlength="255"
                   value="{{ old('note', $absence->note) }}" class="{{ $inputClasses }}">
        </div>
    </div>

    <div class="mt-6 flex items-center gap-3">
        <button type="submit"
                class="rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
            {{ $isEdit ? __('app.absences.save') : __('app.absences.create_btn') }}
        </button>
        <a href="{{ route('panel.absences.index') }}" class="text-sm text-neutral-500 hover:text-neutral-700 dark:hover:text-neutral-300">{{ __('app.common.cancel') }}</a>
    </div>
</div>

@push('scripts')
    <script>
        // El «Subtipo» cambia según el tipo. Las horas solo aparecen para el tipo
        // «Ausencia» y cuando la ausencia es de un único día (desde = hasta).
        (function () {
            const map = @json(collect(\App\Models\Absence::SUBTYPES)->map(fn ($subs) => collect($subs)->mapWithKeys(fn ($s) => [$s => __('app.absences.subtypes.'.$s)])));
            const leave = @json(\App\Models\Absence::TYPE_LEAVE);
            const compensation = @json(\App\Models\Absence::SUBTYPE_COMPENSATION);
            const compHint = document.querySelector('[data-compensation-hint]');
            const typeSel = document.getElementById('type');
            const sub = document.getElementById('subtype');
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');
            const hoursFields = document.querySelectorAll('[data-hours-field]');
            const startTime = document.getElementById('start_time');
            const endTime = document.getElementById('end_time');
            if (! typeSel || ! sub) return;

            // El aviso de compensación explica que descuenta la bolsa automáticamente.
            const syncHint = () => compHint?.classList.toggle('hidden', sub.value !== compensation);

            const syncSubtype = () => {
                sub.innerHTML = '';
                for (const [value, label] of Object.entries(map[typeSel.value] || {})) sub.add(new Option(label, value));
                // Avisa al select buscable, que dibuja su propio botón, y de paso al aviso
                sub.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const syncHours = () => {
                const end = endDate.value || startDate.value;
                const show = typeSel.value === leave && startDate.value && end === startDate.value;
                hoursFields.forEach((el) => el.classList.toggle('hidden', ! show));
                if (! show && startTime && endTime) { startTime.value = ''; endTime.value = ''; }
            };

            typeSel.addEventListener('change', () => { syncSubtype(); syncHours(); });
            sub.addEventListener('change', syncHint);
            startDate?.addEventListener('change', syncHours);
            endDate?.addEventListener('change', syncHours);
        })();
    </script>
@endpush
