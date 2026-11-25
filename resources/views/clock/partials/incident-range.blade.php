@if ($in === null)
    <span class="text-neutral-500 dark:text-neutral-400">{{ __('app.incidents.none') }}</span>
@else
    {{ $in->format('d/m H:i') }} → {{ $out?->format('H:i') ?? __('app.clock.open_badge') }}
@endif
