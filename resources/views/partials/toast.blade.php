{{--
    Notificaciones tipo toast en la esquina superior derecha.
    - Muestra los mensajes flash de sesión (status / error / warning).
    - Expone window.toast(mensaje, tipo) para lanzarlas desde cualquier script.
--}}
<div id="toast-container" class="pointer-events-none fixed inset-x-4 top-4 z-[100] ml-auto flex max-w-sm flex-col gap-2 sm:inset-x-6 sm:top-6"></div>

<script>
    window.toast = (function () {
        const container = document.getElementById('toast-container');

        const config = {
            success: {
                ring: 'ring-green-200 dark:ring-green-500/30',
                icon: 'text-green-600 dark:text-green-400',
                svg: '<path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />',
            },
            error: {
                ring: 'ring-red-200 dark:ring-red-500/30',
                icon: 'text-red-600 dark:text-red-400',
                svg: '<path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />',
            },
            warning: {
                ring: 'ring-amber-200 dark:ring-amber-500/30',
                icon: 'text-amber-600 dark:text-amber-400',
                svg: '<path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />',
            },
        };

        function show(message, type) {
            if (! message || ! container) return;
            const c = config[type] || config.success;

            const el = document.createElement('div');
            el.className = 'app-toast pointer-events-auto flex translate-x-2 items-start gap-3 rounded-xl border border-neutral-200 bg-white px-4 py-3 opacity-0 shadow-lg shadow-neutral-950/10 ring-1 transition-all duration-300 dark:border-neutral-800 dark:bg-neutral-900 dark:shadow-black/40 ' + c.ring;
            el.innerHTML =
                '<svg class="mt-0.5 size-5 shrink-0 ' + c.icon + '" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">' + c.svg + '</svg>' +
                '<p class="min-w-0 flex-1 text-sm text-neutral-700 dark:text-neutral-200"></p>' +
                '<button type="button" class="-mr-1 shrink-0 rounded-md p-0.5 text-neutral-500 dark:text-neutral-400 transition hover:text-neutral-600 dark:hover:text-neutral-200" aria-label="cerrar">' +
                '<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>';

            el.querySelector('p').textContent = message;
            container.appendChild(el);

            requestAnimationFrame(() => el.classList.remove('translate-x-2', 'opacity-0'));

            const dismiss = () => {
                clearTimeout(timer);
                el.classList.add('translate-x-2', 'opacity-0');
                setTimeout(() => el.remove(), 300);
            };

            let timer;
            let remaining = 5000;
            let startedAt = Date.now();

            const resume = () => {
                if (remaining <= 0) return dismiss();
                startedAt = Date.now();
                timer = setTimeout(dismiss, remaining);
            };

            const pause = () => {
                clearTimeout(timer);
                remaining -= Date.now() - startedAt;
            };

            el.addEventListener('mouseenter', pause);
            el.addEventListener('mouseleave', resume);
            el.addEventListener('focusin', pause);
            el.addEventListener('focusout', resume);

            el.addEventListener('click', dismiss);
            resume();
        }

        return show;
    })();

    @if (session('status')) window.toast(@json(session('status')), 'success'); @endif
    @if (session('error')) window.toast(@json(session('error')), 'error'); @endif
    @if (session('warning')) window.toast(@json(session('warning')), 'warning'); @endif
    @foreach ($errors->all() as $validationError)
        window.toast(@json($validationError), 'error');
    @endforeach
</script>
