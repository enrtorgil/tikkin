@extends('layouts.app')

@section('title', __('app.profile.title').' · '.__('app.brand'))

@php($inputClasses = 'block w-full rounded-md border-0 px-3 py-2 text-neutral-900 ring-1 ring-inset ring-neutral-300 placeholder:text-neutral-400 focus:ring-2 focus:ring-inset focus:ring-neutral-500 dark:bg-neutral-800 dark:text-white dark:ring-neutral-700 dark:placeholder:text-neutral-500')
@php($labelClasses = 'mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-300')
@php($cardClasses = 'rounded-lg bg-white p-5 shadow-sm ring-1 ring-neutral-200 dark:bg-neutral-900 dark:ring-neutral-800')

@section('content')
    <div class="max-w-[1720px]">
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight">{{ __('app.profile.title') }}</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.profile.subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('panel.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid gap-6 lg:grid-cols-3 lg:items-stretch">
                <div class="space-y-6 lg:col-span-2">
                    <div class="{{ $cardClasses }}">
                        <h2 class="mb-4 text-base font-semibold">{{ __('app.profile.personal_data') }}</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="name" class="{{ $labelClasses }}">{{ __('app.profile.name') }} *</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="{{ $inputClasses }}">
                            </div>
                            <div>
                                <label for="email" class="{{ $labelClasses }}">{{ __('app.profile.email') }} *</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClasses }}">
                            </div>
                        </div>
                    </div>

                    <div class="{{ $cardClasses }}">
                        <h2 class="mb-4 text-base font-semibold">{{ __('app.profile.security') }}</h2>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="{{ $labelClasses }}">{{ __('app.profile.new_password') }}</label>
                                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $inputClasses }}">
                                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.profile.new_password_hint') }}</p>
                            </div>
                            <div>
                                <label for="password_confirmation" class="{{ $labelClasses }}">{{ __('app.profile.confirm_password') }}</label>
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $inputClasses }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="current_password" class="{{ $labelClasses }}">{{ __('app.profile.current_password') }}</label>
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $inputClasses }} sm:max-w-sm">
                                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.profile.current_password_hint') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="{{ $cardClasses }} flex flex-col">
                    <h2 class="mb-4 text-base font-semibold">{{ __('app.profile.photo') }}</h2>
                    <div class="flex flex-1 items-center justify-center py-4">
                        @include('partials.avatar-uploader', [
                            'name' => $user->name,
                            'url' => $user->avatarUrl(),
                            'vertical' => true,
                            'size' => 'size-40',
                            'textSize' => 'text-5xl',
                        ])
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="mt-6 rounded-md bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-800 dark:bg-white dark:text-black dark:hover:bg-neutral-200">
                {{ __('app.profile.save') }}
            </button>
        </form>
    </div>
@endsection
