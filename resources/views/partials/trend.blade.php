{{--
    Tendencia vs día anterior: flecha diagonal ↗/↘ + texto, coloreada según sea mejora o no.
    Params:
      $delta       int  — diferencia (día actual - día anterior); el signo marca la flecha.
      $goodWhenUp  bool — si subir es "bueno" (verde). En "Sin fichar" bajar es lo bueno.
      $text        string — texto ya formateado (p. ej. "+4 vs ayer").
      $class       string — clases del contenedor (opcional, por defecto "mt-3").
--}}
@php
    $none = $delta === 0;
    $good = $none ? null : ($goodWhenUp ? $delta > 0 : $delta < 0);
    $color = $none
        ? 'text-neutral-500 dark:text-neutral-400'
        : ($good ? 'text-green-600 dark:text-green-400' : 'text-red-500 dark:text-red-400');
@endphp
<p class="{{ $class ?? 'mt-3' }} flex items-center gap-1 text-xs font-medium {{ $color }}">
    @if ($none)
        <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M4 10a.75.75 0 0 1 .75-.75h10.5a.75.75 0 0 1 0 1.5H4.75A.75.75 0 0 1 4 10Z" />
        </svg>
    @else
        <svg class="size-3.5 {{ $delta > 0 ? '' : 'rotate-90' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" />
        </svg>
    @endif
    {{ $text }}
</p>
