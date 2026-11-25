{{-- Ikurriña: fondo rojo, aspa verde y cruz blanca. El fondo ya es del color de las
     esquinas, así que no hay halo al recortarlas el border-radius. --}}
<svg class="{{ $class ?? 'h-4 w-6' }} shrink-0 rounded-[2px] shadow-sm ring-1 ring-black/10" viewBox="0 0 60 40" preserveAspectRatio="none" aria-hidden="true">
    <rect width="60" height="40" fill="#D52B1E"/>
    <path d="M0,0 L60,40 M60,0 L0,40" stroke="#009B48" stroke-width="9"/>
    <path d="M30,0 v40 M0,20 h60" stroke="#fff" stroke-width="9"/>
</svg>
