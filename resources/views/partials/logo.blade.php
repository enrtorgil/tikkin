{{-- La marca es el nombre: «Tikk» en el color del texto e «in» en el de la marca, con
     un poco de aire entre la k y la i. No lleva icono (el check es solo el favicon) ni
     cambia con el nombre de la empresa. Con `tagline`, el lema va al lado (debajo en móvil);
     `taglineClass` permite ocultarlo donde otra parte de la página ya lo dice. --}}
<span class="brand-lockup min-w-0">
    <span class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">Tikk<span class="brand-in text-brand-600 dark:text-brand-400">in</span></span>
    @if ($tagline ?? false)
        <span class="truncate text-sm text-neutral-500 dark:text-neutral-400 {{ $taglineClass ?? '' }}">{{ __('app.clock.tagline') }}</span>
    @endif
</span>
