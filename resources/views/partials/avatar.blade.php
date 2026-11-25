{{--
    Avatar de usuario: muestra la imagen si existe, si no las iniciales del nombre.
    Params:
      $name  string       — nombre completo (para iniciales y alt).
      $url   ?string      — URL de la imagen (null → iniciales).
      $class string       — tamaño del círculo (def. 'size-9').
      $text  string       — tamaño de fuente de las iniciales (def. 'text-sm').
--}}
@php($initials = collect(explode(' ', trim($name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode(''))
@if (! empty($url))
    <img src="{{ $url }}" alt="{{ $name }}" class="{{ $class ?? 'size-9' }} shrink-0 rounded-full object-cover">
@else
    <span class="{{ $class ?? 'size-9' }} grid shrink-0 place-items-center rounded-full bg-brand-500/15 {{ $text ?? 'text-sm' }} font-semibold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">{{ $initials }}</span>
@endif
