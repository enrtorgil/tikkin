@php($isEdit = $user->exists)
@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700 dark:placeholder:text-neutral-500')
@php($labelClasses = 'mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300')
@php($cardClasses = 'rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800')

<div class="grid gap-6 lg:grid-cols-2 lg:items-start">
    <div class="space-y-5">
        <div class="{{ $cardClasses }}">
            <h2 class="mb-4 text-base font-semibold">{{ __('app.users.basic_data') }}</h2>
            <div class="flex flex-wrap items-end gap-4">
                <div class="min-w-32 flex-1">
                    <label for="name" class="{{ $labelClasses }}">{{ __('app.users.name') }} *</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="{{ $inputClasses }}">
                </div>
                <div class="min-w-32 flex-1">
                    <label for="role" class="{{ $labelClasses }}">{{ __('app.users.role') }} *</label>
                    <select id="role" name="role" data-searchable class="{{ $inputClasses }}">
                        <option value="user" @selected(old('role', $user->role ?? 'user') === 'user')>{{ __('app.users.roles.user') }}</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>{{ __('app.users.roles.admin') }}</option>
                        @if (auth()->user()->isSuperadmin())
                            <option value="superadmin" @selected(old('role', $user->role) === 'superadmin')>{{ __('app.users.roles.superadmin') }}</option>
                        @endif
                    </select>
                </div>
                <div class="flex h-9 shrink-0 items-center">
                    @include('partials.toggle', [
                        'name' => 'active',
                        'checked' => (bool) old('active', $user->exists ? $user->active : true),
                        'label' => __('app.users.user_active'),
                    ])
                </div>
            </div>

            @if ($isEdit)
                <div id="role-change-warning" class="mt-4 hidden rounded-md bg-amber-50 px-3 py-2.5 text-xs text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/30">
                    {{ __('app.users.role_change_warning') }}
                </div>
            @endif
        </div>

        <div class="{{ $cardClasses }}" data-role-section="user">
            <h2 class="text-base font-semibold">{{ __('app.users.contract_and_shifts') }}</h2>
            <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.users.contract_hint') }}</p>
            <div class="grid grid-cols-1 gap-4 2xl:grid-cols-2">
                <div>
                    <label for="contract_hours" class="{{ $labelClasses }}">{{ __('app.users.contract_hours') }}</label>
                    <input id="contract_hours" name="contract_hours" type="number" step="0.5" min="0.5" max="999"
                           value="{{ old('contract_hours', $user->contract_hours !== null ? $user->contract_hours + 0 : null) }}"
                           placeholder="40" class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="contract_period" class="{{ $labelClasses }}">{{ __('app.users.period') }}</label>
                    <select id="contract_period" name="contract_period" data-searchable class="{{ $inputClasses }}">
                        <option value="">{{ __('app.users.no_contract') }}</option>
                        <option value="day" @selected(old('contract_period', $user->contract_period) === 'day')>{{ __('app.users.per_day') }}</option>
                        <option value="week" @selected(old('contract_period', $user->contract_period) === 'week')>{{ __('app.users.per_week') }}</option>
                        <option value="month" @selected(old('contract_period', $user->contract_period) === 'month')>{{ __('app.users.per_month') }}</option>
                    </select>
                </div>
                {{-- Patrón de trabajo: fija cuánto vale UNA jornada, y por tanto cuánto
                     descuenta del objetivo un día de ausencia (contrato / días por semana). --}}
                @php($currentPattern = old('work_pattern', $user->working_days_per_week !== null && ! is_array($user->working_days) ? 'rotating' : 'fixed'))
                @php($currentDays = old('working_days', is_array($user->working_days) && $user->working_days !== [] ? $user->working_days : \App\Models\Setting::defaultWorkingDays()))
                <div class="2xl:col-span-2" data-work-pattern>
                    <span class="{{ $labelClasses }}">{{ __('app.users.work_pattern') }}</span>
                    <div class="mt-2.5 flex flex-wrap items-center gap-x-5 gap-y-2">
                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            @foreach (['fixed', 'rotating'] as $pattern)
                                <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200">
                                    <input type="radio" name="work_pattern" value="{{ $pattern }}" @checked($currentPattern === $pattern)
                                           class="size-4 border-neutral-300 text-brand-600 focus:ring-brand-500 dark:border-neutral-600 dark:bg-neutral-800">
                                    {{ __('app.users.work_pattern_'.$pattern) }}
                                </label>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap gap-1.5 sm:ms-auto" data-pattern-panel="fixed">
                            @foreach (\App\Models\User::WEEKDAYS as $day)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="working_days[]" value="{{ $day }}" class="peer sr-only"
                                           @checked(in_array($day, (array) $currentDays, true))>
                                    <span class="flex size-9 items-center justify-center rounded-md text-sm font-medium text-neutral-500 ring-1 ring-inset ring-neutral-300 transition peer-checked:bg-brand-600 peer-checked:text-white peer-checked:ring-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:text-neutral-400 dark:ring-neutral-700">
                                        {{ __('app.users.weekday_initials.'.$day) }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="hidden sm:ms-auto" data-pattern-panel="rotating">
                            <input name="working_days_per_week" type="number" min="1" max="7" inputmode="numeric"
                                   value="{{ old('working_days_per_week', $user->working_days_per_week ?? \App\Models\Setting::defaultDaysPerWeek()) }}"
                                   class="{{ $inputClasses }} max-w-32" aria-label="{{ __('app.users.work_pattern_rotating') }}">
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-neutral-500 dark:text-neutral-400" data-pattern-panel="fixed">
                        {{ __('app.users.work_pattern_fixed_hint') }}</p>
                    <p class="mt-4 hidden text-xs text-neutral-500 dark:text-neutral-400" data-pattern-panel="rotating">
                        {{ __('app.users.work_pattern_rotating_hint') }}</p>
                </div>

                <div>
                    <label for="auto_close_time" class="{{ $labelClasses }}">{{ __('app.users.auto_close_time') }}</label>
                    <input id="auto_close_time" name="auto_close_time" type="time"
                           value="{{ old('auto_close_time', $user->auto_close_time ? substr($user->auto_close_time, 0, 5) : null) }}"
                           class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="max_shift_duration" class="{{ $labelClasses }}">{{ __('app.users.max_shift_duration') }}</label>
                    <input id="max_shift_duration" name="max_shift_duration" type="number" min="15" max="2880"
                           value="{{ old('max_shift_duration', $user->max_shift_duration) }}"
                           placeholder="600" class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="balance_opening" class="{{ $labelClasses }}">{{ __('app.users.balance_opening') }}</label>
                    <input id="balance_opening" name="balance_opening" type="number" step="0.25" min="-9999" max="9999"
                           value="{{ old('balance_opening', $user->balance_opening !== null ? $user->balance_opening + 0 : null) }}"
                           placeholder="0" class="{{ $inputClasses }}">
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.users.balance_opening_hint') }}</p>
                </div>
                <div>
                    <label for="balance_since" class="{{ $labelClasses }}">{{ __('app.users.balance_since') }}</label>
                    <input id="balance_since" name="balance_since" type="date"
                           value="{{ old('balance_since', $user->balance_since?->format('Y-m-d')) }}"
                           class="{{ $inputClasses }}">
                    <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.users.balance_since_hint') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-5">
        <div class="{{ $cardClasses }}">
            <h2 class="mb-4 text-base font-semibold">{{ __('app.profile.photo') }}</h2>
            @include('partials.avatar-uploader', [
                'name' => $user->name ?? '',
                'url' => $user->avatarUrl(),
                'vertical' => true,
                'size' => 'size-28',
                'textSize' => 'text-3xl',
            ])
        </div>

        <div class="{{ $cardClasses }}" data-role-section="user">
            <h2 class="text-base font-semibold">{{ __('app.users.clock_access') }}</h2>
            <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.users.clock_access_hint') }}</p>
            <div class="grid grid-cols-1 gap-4 2xl:grid-cols-2">
                <div>
                    <label for="nif" class="{{ $labelClasses }}">{{ __('app.users.nif') }}</label>
                    <input id="nif" name="nif" type="text" value="{{ old('nif', $user->nif) }}" maxlength="20"
                           autocapitalize="characters" spellcheck="false" placeholder="12345678A" class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="pin" class="{{ $labelClasses }}">{{ __('app.auth.pin') }} {{ $isEdit ? __('app.users.keep_if_blank') : '*' }}</label>
                    <div class="flex gap-2">
                        <input id="pin" name="pin" type="text" value="{{ old('pin') }}" inputmode="numeric" pattern="[0-9]*"
                               maxlength="4" placeholder="{{ __('app.users.pin_placeholder') }}" autocomplete="off" class="{{ $inputClasses }}">
                        <button type="button" id="generate-pin"
                                class="shrink-0 rounded-md px-3 py-2 text-sm font-medium text-neutral-700 ring-1 ring-inset ring-neutral-300 hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                            {{ __('app.users.generate') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="{{ $cardClasses }}" data-role-section="admin">
            <h2 class="text-base font-semibold">{{ __('app.users.admin_access') }}</h2>
            <p class="mb-4 mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.users.admin_access_hint') }}</p>
            <div class="grid grid-cols-1 gap-4 2xl:grid-cols-2">
                <div>
                    <label for="email" class="{{ $labelClasses }}">{{ __('app.users.email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="{{ $inputClasses }}">
                </div>
                <div>
                    <label for="password" class="{{ $labelClasses }}">{{ __('app.auth.password') }} {{ $isEdit ? __('app.users.keep_if_blank') : '' }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $inputClasses }}">
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-6 flex items-center gap-3">
    <button type="submit"
            class="rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
        {{ $isEdit ? __('app.users.save') : __('app.users.create') }}
    </button>
    <a href="{{ route('panel.users.index') }}" class="text-sm text-neutral-500 hover:text-neutral-700 dark:hover:text-neutral-300">{{ __('app.users.cancel') }}</a>
</div>

@push('scripts')
    <script>
        const roleSelect = document.getElementById('role');
        const sections = document.querySelectorAll('[data-role-section]');
        const originalRole = roleSelect.value;
        const roleWarning = document.getElementById('role-change-warning');
        const applyRole = () => {
            const isWorker = roleSelect.value === 'user';
            sections.forEach(section => {
                const forWorker = section.dataset.roleSection === 'user';
                const disabled = forWorker !== isWorker;
                section.classList.toggle('opacity-50', disabled);
                section.classList.toggle('pointer-events-none', disabled);
            });
            // Aviso: al editar, cambiar el rol descarta los datos del rol anterior
            roleWarning?.classList.toggle('hidden', roleSelect.value === originalRole);
        };
        roleSelect.addEventListener('change', applyRole);
        applyRole();

        // (El toggle del patrón de trabajo vive en public/js/app.js: lo comparten
        //  la ficha del trabajador y los valores genéricos de Configuración.)

        document.getElementById('generate-pin').addEventListener('click', () => {
            const pin = document.getElementById('pin');
            pin.value = String(Math.floor(1000 + Math.random() * 9000));
            pin.type = 'text';
        });
    </script>
@endpush
