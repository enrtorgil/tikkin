{{--
    Subida de avatar con vista previa. Requiere que el <form> lleve
    enctype="multipart/form-data". Params:
      $name     string  — nombre completo (para las iniciales de reserva).
      $url      ?string — avatar actual (null → iniciales).
      $vertical bool    — apila avatar sobre los botones y centra (def. false).
      $size     string  — tamaño del avatar (def. 'size-20').
      $textSize string  — tamaño de las iniciales (def. 'text-2xl').
--}}
@php($editable = ! \App\Support\Demo::enabled())
@php($initials = collect(explode(' ', trim($name)))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode(''))
@php($vertical = $vertical ?? false)
@php($size = $size ?? 'size-20')
@php($textSize = $textSize ?? 'text-2xl')
@php($inputId = 'avatar-'.\Illuminate\Support\Str::random(6))
<div class="{{ $vertical ? 'flex flex-col items-center gap-8 text-center' : 'flex items-center gap-5' }}" data-avatar-uploader>
    @unless ($editable)
        <img src="{{ $url }}" alt="{{ $name }}" class="{{ $size }} shrink-0 rounded-full object-cover {{ $url ? '' : 'hidden' }}">
        <span class="{{ $size }} grid shrink-0 place-items-center rounded-full bg-brand-500/15 {{ $textSize }} font-semibold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300 {{ $url ? 'hidden' : '' }}">{{ $initials }}</span>
    @else
    <label for="{{ $inputId }}" title="{{ __('app.profile.change_photo') }}" class="group relative block shrink-0 cursor-pointer">
        <img data-avatar-preview src="{{ $url }}" alt="{{ $name }}" class="{{ $size }} rounded-full object-cover {{ $url ? '' : 'hidden' }}">
        <span data-avatar-fallback class="{{ $size }} grid place-items-center rounded-full bg-brand-500/15 {{ $textSize }} font-semibold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300 {{ $url ? 'hidden' : '' }}">{{ $initials }}</span>
        <span aria-hidden="true" class="absolute inset-0 grid place-items-center rounded-full bg-black/55 text-white opacity-0 transition group-hover:opacity-100">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
            </svg>
        </span>
    </label>
    <div class="space-y-2 {{ $vertical ? 'w-full' : '' }}">
        <div class="flex flex-wrap items-center gap-2 {{ $vertical ? 'justify-center' : '' }}">
            <label class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-neutral-700 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                {{ __('app.profile.change_photo') }}
                <input id="{{ $inputId }}" type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="sr-only" data-avatar-input>
            </label>
            <button type="button" data-avatar-remove
                    data-confirm="{{ __('app.profile.remove_photo_confirm') }}"
                    data-confirm-ok="{{ __('app.profile.remove_photo') }}" data-confirm-variant="danger"
                    class="rounded-md px-3 py-1.5 text-sm font-medium text-red-600 ring-1 ring-inset ring-red-200 transition hover:bg-red-50 dark:text-red-400 dark:ring-red-500/30 dark:hover:bg-red-500/10 {{ $url ? '' : 'hidden' }}">
                {{ __('app.profile.remove_photo') }}
            </button>
            <input type="hidden" name="remove_avatar" value="0" data-avatar-remove-flag>
        </div>
        <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ __('app.profile.photo_hint') }}</p>
    </div>
    @endunless
</div>
