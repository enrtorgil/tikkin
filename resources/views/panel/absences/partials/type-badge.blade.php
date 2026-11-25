@php($styles = [
    'vacation' => 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-400/30',
    'holiday' => 'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-500/10 dark:text-purple-300 dark:ring-purple-400/30',
    'leave' => 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/30',
])
@php($fallback = 'bg-neutral-100 text-neutral-600 ring-neutral-500/20 dark:bg-white/10 dark:text-neutral-300 dark:ring-white/15')
<span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $styles[$absence->type] ?? $fallback }}">
    {{ __('app.absences.types.'.$absence->type) }}
</span>
@if ($absence->subtype)
    <span class="ml-1 text-xs {{ $absence->subtype === \App\Models\Absence::SUBTYPE_UNJUSTIFIED ? 'text-red-600 dark:text-red-400' : 'text-neutral-500 dark:text-neutral-400' }}">{{ __('app.absences.subtypes.'.$absence->subtype) }}</span>
@endif
