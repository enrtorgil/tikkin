{{--
    Modal de confirmación genérico. Cualquier <form data-confirm="mensaje"> se
    intercepta al enviar y pide confirmación aquí (sustituye a confirm()).
    Los <button data-confirm="mensaje"> que no envían formulario (acciones que
    solo tocan el DOM) también se interceptan: solo se ejecutan si se confirma.
    Atributos opcionales del form o botón:
      data-confirm-title="Título"
      data-confirm-ok="Texto del botón"
      data-confirm-variant="danger"   (botón rojo)
--}}
<dialog id="confirm-dialog"
        class="m-auto w-[calc(100%_-_2rem)] max-w-sm rounded-xl border border-neutral-200 bg-white p-0 text-neutral-800 shadow-xl backdrop:bg-black/50 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-100">
    <div class="p-5">
        <h2 data-confirm-title class="text-lg font-semibold text-neutral-900 dark:text-white">{{ __('app.common.confirm_title') }}</h2>
        <p data-confirm-body class="mt-1.5 text-sm text-neutral-500 dark:text-neutral-400"></p>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" data-confirm-cancel
                    class="rounded-lg px-4 py-2 text-sm font-medium text-neutral-600 ring-1 ring-inset ring-neutral-300 transition hover:bg-neutral-50 dark:text-neutral-300 dark:ring-neutral-700 dark:hover:bg-neutral-800">
                {{ __('app.common.cancel') }}
            </button>
            <button type="button" data-confirm-ok
                    class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-500">
                {{ __('app.common.confirm') }}
            </button>
        </div>
    </div>
</dialog>

<script>
    (function () {
        const dialog = document.getElementById('confirm-dialog');
        if (! dialog) return;

        const title = dialog.querySelector('[data-confirm-title]');
        const body = dialog.querySelector('[data-confirm-body]');
        const okBtn = dialog.querySelector('[data-confirm-ok]');
        const cancelBtn = dialog.querySelector('[data-confirm-cancel]');
        const defaults = { title: title.textContent, ok: okBtn.textContent };
        let pending = null;

        const okClasses = {
            base: 'rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm transition',
            brand: ' bg-brand-600 hover:bg-brand-500',
            danger: ' bg-red-600 hover:bg-red-500',
        };

        const ask = (el) => {
            pending = el;
            body.textContent = el.dataset.confirm;
            title.textContent = el.dataset.confirmTitle || defaults.title;
            okBtn.textContent = el.dataset.confirmOk || defaults.ok;
            okBtn.className = okClasses.base + (el.dataset.confirmVariant === 'danger' ? okClasses.danger : okClasses.brand);
            dialog.showModal();
        };

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (! form || form.dataset.confirmed === '1') return;

            event.preventDefault();
            ask(form);
        });

        document.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-confirm]');
            if (! button || button.dataset.confirmed === '1') return;
            if (button.closest('form[data-confirm]')) return;

            event.preventDefault();
            event.stopPropagation();
            ask(button);
        }, true);

        okBtn.addEventListener('click', () => {
            if (! pending) return;
            const el = pending;
            pending = null;
            el.dataset.confirmed = '1';
            dialog.close();

            if (el.tagName === 'FORM') {
                el.requestSubmit ? el.requestSubmit() : el.submit();
                return;
            }

            el.click();
            delete el.dataset.confirmed;
        });

        cancelBtn.addEventListener('click', () => { pending = null; dialog.close(); });
        dialog.addEventListener('cancel', () => { pending = null; });
    })();
</script>
