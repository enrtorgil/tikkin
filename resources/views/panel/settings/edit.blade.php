@extends('layouts.app')

@section('title', __('app.settings.title') . ' · ' . __('app.brand'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700 dark:placeholder:text-neutral-500')
@php($labelClasses = 'mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300')
@php($cardClasses = 'rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800')

@section('content')
    <div class="max-w-[1720px]">
        <h1 class="mb-6 text-2xl font-bold tracking-tight">{{ __('app.settings.title') }}</h1>

        <form method="POST" action="{{ route('panel.settings.update') }}">
            @csrf
            @method('PUT')

            <div class="settings-split grid gap-6">
                <div class="space-y-6">
                    <div class="{{ $cardClasses }}">
                        <h2 class="text-base font-semibold">{{ __('app.settings.company') }}</h2>
                        <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                            {{ __('app.settings.company_hint') }}</p>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="company_name"
                                    class="{{ $labelClasses }}">{{ __('app.settings.company_name') }}</label>
                                <input id="company_name" name="company_name" type="text"
                                    value="{{ old('company_name', $settings['company_name']) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                            <div>
                                <label for="company_cif"
                                    class="{{ $labelClasses }}">{{ __('app.settings.company_cif') }}</label>
                                <input id="company_cif" name="company_cif" type="text" maxlength="20"
                                    value="{{ old('company_cif', $settings['company_cif']) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="company_address"
                                    class="{{ $labelClasses }}">{{ __('app.settings.company_address') }}</label>
                                <input id="company_address" name="company_address" type="text"
                                    value="{{ old('company_address', $settings['company_address']) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                            <div>
                                <label for="company_phone"
                                    class="{{ $labelClasses }}">{{ __('app.settings.company_phone') }}</label>
                                <input id="company_phone" name="company_phone" type="text" maxlength="30"
                                    value="{{ old('company_phone', $settings['company_phone']) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                            <div>
                                <label for="company_email"
                                    class="{{ $labelClasses }}">{{ __('app.settings.company_email') }}</label>
                                <input id="company_email" name="company_email" type="email"
                                    value="{{ old('company_email', $settings['company_email']) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                        </div>
                    </div>

                    <div class="{{ $cardClasses }}">
                        <h2 class="text-base font-semibold">{{ __('app.settings.defaults') }}</h2>
                        <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                            {{ __('app.settings.defaults_hint') }}</p>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="default_auto_close_time"
                                    class="{{ $labelClasses }}">{{ __('app.settings.default_auto_close_time') }}</label>
                                <input id="default_auto_close_time" name="default_auto_close_time" type="time"
                                    value="{{ old('default_auto_close_time', $settings['default_auto_close_time'] ? substr($settings['default_auto_close_time'], 0, 5) : null) }}"
                                    class="{{ $inputClasses }}">
                            </div>
                            <div>
                                <label for="default_max_shift_duration"
                                    class="{{ $labelClasses }}">{{ __('app.settings.default_max_shift_duration') }}</label>
                                <input id="default_max_shift_duration" name="default_max_shift_duration" type="number"
                                    min="15" max="2880"
                                    value="{{ old('default_max_shift_duration', $settings['default_max_shift_duration']) }}"
                                    placeholder="600" class="{{ $inputClasses }}">
                            </div>

                            {{-- Patrón de trabajo genérico: el que hereda quien no tenga el suyo. --}}
                            @php($defaultDays = \App\Models\Setting::defaultWorkingDays())
                            @php($defaultPattern = old('default_work_pattern', $defaultDays === null ? 'rotating' : 'fixed'))
                            <div class="sm:col-span-2" data-work-pattern>
                                <span class="{{ $labelClasses }}">{{ __('app.settings.default_work_pattern') }}</span>
                                <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-2">
                                    <div class="flex flex-wrap gap-x-5 gap-y-2">
                                        @foreach (['fixed', 'rotating'] as $pattern)
                                            <label
                                                class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200">
                                                <input type="radio" name="default_work_pattern" value="{{ $pattern }}"
                                                    @checked($defaultPattern === $pattern)
                                                    class="size-4 border-neutral-300 text-brand-600 focus:ring-brand-500 dark:border-neutral-600 dark:bg-neutral-800">
                                                {{ __('app.users.work_pattern_' . $pattern) }}
                                            </label>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-wrap gap-1.5 sm:ms-auto" data-pattern-panel="fixed">
                                        @foreach (\App\Models\User::WEEKDAYS as $day)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="default_working_days[]"
                                                    value="{{ $day }}" class="peer sr-only"
                                                    @checked(in_array($day, (array) old('default_working_days', $defaultDays ?? \App\Models\User::DEFAULT_WORKING_DAYS), true))>
                                                <span
                                                    class="flex size-9 items-center justify-center rounded-md text-sm font-medium text-neutral-500 ring-1 ring-inset ring-neutral-300 transition peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:text-neutral-400 dark:ring-neutral-700">
                                                    {{ __('app.users.weekday_initials.' . $day) }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <div class="hidden sm:ms-auto" data-pattern-panel="rotating">
                                        <input name="default_working_days_per_week" type="number" min="1" max="7"
                                            inputmode="numeric"
                                            value="{{ old('default_working_days_per_week', \App\Models\Setting::defaultDaysPerWeek()) }}"
                                            class="{{ $inputClasses }} max-w-32"
                                            aria-label="{{ __('app.users.work_pattern_rotating') }}">
                                    </div>
                                </div>

                                <p class="mt-4 text-xs text-neutral-500 dark:text-neutral-400">
                                    {{ __('app.settings.default_work_pattern_hint') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="{{ $cardClasses }}">
                    <h2 class="text-base font-semibold">{{ __('app.settings.features') }}</h2>
                    <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                        {{ __('app.settings.features_hint') }}</p>
                    <div class="space-y-3">
                        @foreach (['feature_control_turnos', 'feature_cierre_automatico', 'feature_duracion_maxima', 'feature_geolocalizacion'] as $feature)
                            <div
                                class="flex items-center justify-between gap-4 rounded-lg px-3 py-3 ring-1 ring-neutral-200 dark:ring-neutral-800">
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium">{{ __('app.settings.' . $feature) }}</span>
                                    <span
                                        class="block text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.settings.' . $feature . '_desc') }}</span>
                                </span>
                                @include('partials.toggle', [
                                    'name' => $feature,
                                    'checked' => old($feature, $settings[$feature]) === '1',
                                ])
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 flex items-baseline justify-between gap-3">
                        <h2 class="text-base font-semibold">{{ __('app.settings.brand_palette') }}</h2>
                        <span class="text-sm font-medium text-brand-600 dark:text-brand-400" data-palette-name>
                            {{ __('app.settings.palettes.' . $palette) }}
                        </span>
                    </div>
                    <p class="mb-3.5 mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                        {{ __('app.settings.brand_palette_hint') }}</p>

                    <div class="flex flex-wrap gap-2.5" data-palette-picker>
                        @foreach ($palettes as $key => $shades)
                            <label class="relative cursor-pointer" title="{{ __('app.settings.palettes.' . $key) }}">
                                <input type="radio" name="{{ \App\Support\BrandPalette::SETTING_KEY }}"
                                    value="{{ $key }}" class="peer sr-only"
                                    data-name="{{ __('app.settings.palettes.' . $key) }}"
                                    data-shades="{{ json_encode($shades) }}" @checked(old(\App\Support\BrandPalette::SETTING_KEY, $palette) === $key)>
                                <span
                                    class="block size-9 rounded-full shadow-sm ring-1 ring-inset ring-black/10 transition duration-150 hover:scale-110 peer-checked:ring-2 peer-checked:ring-offset-2 peer-checked:ring-[color:var(--sw)] peer-focus-visible:ring-2 peer-focus-visible:ring-offset-2 peer-focus-visible:ring-[color:var(--sw)] dark:ring-white/15 dark:ring-offset-neutral-900"
                                    style="--sw:{{ $shades['600'] }};background-image:linear-gradient(135deg,{{ $shades['400'] }},{{ $shades['700'] }})"></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                                    class="pointer-events-none absolute inset-0 m-auto size-4 scale-50 text-white opacity-0 drop-shadow transition duration-150 peer-checked:scale-100 peer-checked:opacity-100"
                                    aria-hidden="true">
                                    <path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <button type="submit"
                class="mt-6 rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                {{ __('app.settings.save') }}
            </button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const picker = document.querySelector('[data-palette-picker]');
            if (!picker) return;

            const label = document.querySelector('[data-palette-name]');

            picker.addEventListener('change', function(event) {
                const input = event.target.closest('input[type=radio]');
                if (!input) return;

                Object.entries(JSON.parse(input.dataset.shades)).forEach(([shade, hex]) => {
                    document.documentElement.style.setProperty('--color-brand-' + shade, hex);
                });

                if (label) label.textContent = input.dataset.name;
            });
        })();
    </script>
@endpush
