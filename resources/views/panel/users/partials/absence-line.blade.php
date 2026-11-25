{{-- En la lista de compensaciones el tipo se omite: todas son lo mismo --}}
@php(
    $range = $absence->end_date->ne($absence->start_date)
        ? $absence->start_date->format('d/m/Y').' → '.$absence->end_date->format('d/m/Y')
        : $absence->start_date->format('d/m/Y')
)
@php($meta = 'text-right text-neutral-500 dark:text-neutral-400')

<tr>
    <td class="w-full">
        <span class="whitespace-nowrap font-medium text-neutral-700 dark:text-neutral-200">{{ $range }}</span>
        @if ($absence->note)
            <span class="text-neutral-500 dark:text-neutral-400">— {{ $absence->note }}</span>
        @endif
    </td>
    @if ($showType ?? true)
        <td class="{{ $meta }}">{{ __('app.absences.types.'.$absence->type) }}</td>
    @endif
    <td class="{{ $meta }}">
        {{ $absence->isPartial()
            ? substr($absence->start_time, 0, 5).'–'.substr($absence->end_time, 0, 5)
            : __('app.absences.all_day') }}
    </td>
    <td class="text-right font-mono tabular-nums text-neutral-600 dark:text-neutral-300">
        {{ \App\Support\HoursBalance::hm($hours) }}
    </td>
</tr>
