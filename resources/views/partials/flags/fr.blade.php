{{-- Tres bandas contiguas, sin rect de fondo: un blanco por debajo aclararía las
     esquinas al recortarlas el border-radius. --}}
<svg class="{{ $class ?? 'h-4 w-6' }} shrink-0 rounded-[2px] shadow-sm ring-1 ring-black/10" viewBox="0 0 60 40" preserveAspectRatio="none" aria-hidden="true">
    <rect width="20" height="40" fill="#002395"/>
    <rect x="20" width="20" height="40" fill="#fff"/>
    <rect x="40" width="20" height="40" fill="#ED2939"/>
</svg>
