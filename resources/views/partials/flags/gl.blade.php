{{-- La banda azul toca dos esquinas, así que el blanco va en dos triángulos y no
     debajo: un fondo blanco aclararía esas esquinas al recortarlas el border-radius. --}}
<svg class="{{ $class ?? 'h-4 w-6' }} shrink-0 rounded-[2px] shadow-sm ring-1 ring-black/10" viewBox="0 0 60 40" preserveAspectRatio="none" aria-hidden="true">
    <polygon points="0,0 60,0 0,30" fill="#fff"/>
    <polygon points="0,40 0,30 60,0 60,10" fill="#0080C8"/>
    <polygon points="0,40 60,10 60,40" fill="#fff"/>
</svg>
