@extends('layouts.worker')

@section('title', __('app.clock.incidents_title').' · '.__('app.brand'))

@php($badge = 'inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide ring-1 ring-inset')

@section('content')
    <div class="w-full">
        <a href="{{ route('clock.show') }}"
           class="inline-flex items-center gap-1 text-sm font-medium text-neutral-500 transition hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200">
            @include('partials.arrow', ['dir' => 'left'])
            {{ __('app.clock.back_to_clock') }}
        </a>

        <header class="mt-4 sm:flex sm:flex-wrap sm:items-start sm:justify-between sm:gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">{{ __('app.clock.incidents_title') }}</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ __('app.clock.incidents_subtitle') }}</p>
            </div>

            @php($tabs = ['' => __('app.dashboard.filter_all')] + collect(\App\Models\TimeEntryIncident::STATUSES)
                ->mapWithKeys(fn ($value) => [$value => __('app.incidents.status_'.$value)])->all())
            <nav data-segmented class="mt-3 flex flex-wrap gap-0.5 rounded-lg border border-neutral-200 bg-neutral-50 p-0.5 text-xs font-medium dark:border-white/10 dark:bg-white/5 sm:mt-0">
                @foreach ($tabs as $value => $label)
                    @php($active = (string) $status === $value)
                    <a href="{{ route('clock.incidents', $value === '' ? [] : ['status' => $value]) }}"
                       @if ($active) aria-current="page" @endif
                       class="flex items-center gap-1.5 whitespace-nowrap rounded-md px-2.5 py-1.5 transition {{ $active
                            ? 'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-white'
                            : 'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200' }}">
                        {{ $label }}
                        <span class="tabular-nums opacity-60">{{ $value === '' ? $counts->sum() : ($counts[$value] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>
        </header>

        <div class="mt-5 space-y-3">
            @forelse ($incidents as $incident)
                <article class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="{{ $badge }} text-neutral-600 ring-neutral-300 dark:text-neutral-300 dark:ring-neutral-700">
                                {{ __('app.incidents.'.$incident->action) }}
                            </span>

                            @if ($incident->status === \App\Models\TimeEntryIncident::STATUS_PENDING)
                                <span class="{{ $badge }} text-amber-700 ring-amber-300 dark:text-amber-400 dark:ring-amber-500/30">
                                    {{ __('app.incidents.status_pending') }}
                                </span>
                            @elseif ($incident->status === \App\Models\TimeEntryIncident::STATUS_APPROVED)
                                <span class="{{ $badge }} text-green-700 ring-green-300 dark:text-green-400 dark:ring-green-500/30">
                                    {{ __('app.incidents.status_approved') }}
                                </span>
                            @else
                                <span class="{{ $badge }} text-red-700 ring-red-300 dark:text-red-400 dark:ring-red-500/30">
                                    {{ __('app.incidents.status_rejected') }}
                                </span>
                            @endif
                        </div>
                        <span class="text-xs tabular-nums text-neutral-500 dark:text-neutral-400">{{ $incident->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('app.incidents.before') }}</dt>
                            <dd class="mt-0.5 font-mono tabular-nums text-neutral-700 dark:text-neutral-200">
                                @include('clock.partials.incident-range', ['in' => $incident->old_clock_in, 'out' => $incident->old_clock_out])
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-neutral-500 dark:text-neutral-400">{{ __('app.incidents.after') }}</dt>
                            <dd class="mt-0.5 font-mono tabular-nums text-neutral-700 dark:text-neutral-200">
                                @if ($incident->action === \App\Models\TimeEntryIncident::ACTION_DELETE)
                                    {{ __('app.incidents.deleted_entry') }}
                                @else
                                    @include('clock.partials.incident-range', ['in' => $incident->new_clock_in, 'out' => $incident->new_clock_out])
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-3 border-t border-neutral-100 pt-3 text-sm text-neutral-600 dark:border-neutral-800 dark:text-neutral-300">
                        {{ $incident->reason }}
                    </p>

                    <p class="mt-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                        {{ $incident->author?->name ?? __('app.incidents.author_system') }}
                    </p>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-neutral-300 py-10 text-center text-sm text-neutral-500 dark:border-neutral-700 dark:text-neutral-400">
                    {{ $status ? __('app.clock.incidents_empty_filtered') : __('app.clock.incidents_empty') }}
                </p>
            @endforelse
        </div>

        <div class="mt-5">
            {{ $incidents->links() }}
        </div>
    </div>
@endsection
