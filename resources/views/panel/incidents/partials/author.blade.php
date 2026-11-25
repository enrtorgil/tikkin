{{--
    Quién hizo el cambio. Es siempre la persona que actuó de verdad: si un superadmin
    estaba suplantando, firma él (ver Impersonation::actorId()), así que aquí no hace
    falta distinguir nada. Sin autor humano es el cierre automático (el cron).
--}}
@if ($incident->author)
    <span class="whitespace-nowrap">{{ $incident->author }}</span>
@else
    <span class="whitespace-nowrap text-neutral-500 dark:text-neutral-400">{{ __('app.incidents.author_system') }}</span>
@endif
