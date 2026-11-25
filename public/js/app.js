// JS de la app, sin build: se sirve tal cual desde public/js/app.js.
// DataTables/jQuery se cargan aparte (solo en el panel) vía <script>.

// Idioma de las DataTables según el atributo lang del documento
(function () {
    if (!window.DataTable) return;

    // Las flechas son iguales en todos los idiomas; el inglés usa el default de DataTables.
    const paginate = { first: '«', previous: '‹', next: '›', last: '»' };

    const languages = {
        ca: {
            processing: 'Processant...',
            search: 'Cerca:',
            lengthMenu: 'Mostra _MENU_ registres',
            info: 'Mostrant _START_ a _END_ de _TOTAL_ registres',
            infoEmpty: 'Sense registres',
            infoFiltered: '(filtrat de _MAX_ registres)',
            loadingRecords: 'Carregant...',
            zeroRecords: 'No s’han trobat resultats',
            emptyTable: 'No hi ha dades disponibles',
        },
        de: {
            processing: 'Wird verarbeitet...',
            search: 'Suchen:',
            lengthMenu: '_MENU_ Einträge anzeigen',
            info: '_START_ bis _END_ von _TOTAL_ Einträgen',
            infoEmpty: 'Keine Einträge',
            infoFiltered: '(gefiltert aus _MAX_ Einträgen)',
            loadingRecords: 'Wird geladen...',
            zeroRecords: 'Keine Ergebnisse gefunden',
            emptyTable: 'Keine Daten verfügbar',
        },
        es: {
            processing: 'Procesando...',
            search: 'Buscar:',
            lengthMenu: 'Mostrar _MENU_ registros',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            infoEmpty: 'Sin registros',
            infoFiltered: '(filtrado de _MAX_ registros)',
            loadingRecords: 'Cargando...',
            zeroRecords: 'No se han encontrado resultados',
            emptyTable: 'No hay datos disponibles',
        },
        eu: {
            processing: 'Prozesatzen...',
            search: 'Bilatu:',
            lengthMenu: 'Erakutsi _MENU_ erregistro',
            info: '_TOTAL_ erregistrotik _START_ eta _END_ artekoak erakusten',
            infoEmpty: 'Erregistrorik ez',
            infoFiltered: '(_MAX_ erregistrotik iragazita)',
            loadingRecords: 'Kargatzen...',
            zeroRecords: 'Ez da emaitzarik aurkitu',
            emptyTable: 'Ez dago daturik eskuragarri',
        },
        fr: {
            processing: 'Traitement...',
            search: 'Rechercher :',
            lengthMenu: 'Afficher _MENU_ entrées',
            info: 'Affichage de _START_ à _END_ sur _TOTAL_ entrées',
            infoEmpty: 'Aucune entrée',
            infoFiltered: '(filtré à partir de _MAX_ entrées)',
            loadingRecords: 'Chargement...',
            zeroRecords: 'Aucun résultat trouvé',
            emptyTable: 'Aucune donnée disponible',
        },
        gl: {
            processing: 'Procesando...',
            search: 'Buscar:',
            lengthMenu: 'Amosar _MENU_ rexistros',
            info: 'Amosando _START_ a _END_ de _TOTAL_ rexistros',
            infoEmpty: 'Sen rexistros',
            infoFiltered: '(filtrado de _MAX_ rexistros)',
            loadingRecords: 'Cargando...',
            zeroRecords: 'Non se atoparon resultados',
            emptyTable: 'Non hai datos dispoñibles',
        },
        it: {
            processing: 'Elaborazione...',
            search: 'Cerca:',
            lengthMenu: 'Mostra _MENU_ voci',
            info: 'Da _START_ a _END_ di _TOTAL_ voci',
            infoEmpty: 'Nessuna voce',
            infoFiltered: '(filtrate da _MAX_ voci)',
            loadingRecords: 'Caricamento...',
            zeroRecords: 'Nessun risultato trovato',
            emptyTable: 'Nessun dato disponibile',
        },
        pt: {
            processing: 'A processar...',
            search: 'Procurar:',
            lengthMenu: 'Mostrar _MENU_ registos',
            info: 'A mostrar _START_ a _END_ de _TOTAL_ registos',
            infoEmpty: 'Sem registos',
            infoFiltered: '(filtrado de _MAX_ registos)',
            loadingRecords: 'A carregar...',
            zeroRecords: 'Não foram encontrados resultados',
            emptyTable: 'Não há dados disponíveis',
        },
        ro: {
            processing: 'Se procesează...',
            search: 'Caută:',
            lengthMenu: 'Afișează _MENU_ înregistrări',
            info: 'Se afișează de la _START_ la _END_ din _TOTAL_ înregistrări',
            infoEmpty: 'Fără înregistrări',
            infoFiltered: '(filtrate din _MAX_ înregistrări)',
            loadingRecords: 'Se încarcă...',
            zeroRecords: 'Nu s-au găsit rezultate',
            emptyTable: 'Nu există date disponibile',
        },
    };

    Object.assign(window.DataTable.defaults, {
        language: { paginate, ...(languages[document.documentElement.lang] ?? {}) },
        responsive: true,
        processing: true,
    });
})();

// Toggle de tema claro/oscuro (persistido en localStorage). Avisa por evento para
// lo que no se repinta solo con CSS: los mapas de Leaflet eligen su capa de teselas
// al construirse y sin esto se quedaban con el tema anterior hasta recargar.
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-theme-toggle]')) {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
        document.dispatchEvent(new CustomEvent('theme:change', { detail: { dark } }));
    }
});

// Dropdowns genéricos: un clic fuera (o en otro trigger) cierra los demás
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-dropdown-trigger]');

    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        if (trigger && dropdown.contains(trigger)) {
            menu.classList.toggle('hidden');
        } else {
            menu.classList.add('hidden');
        }
    });
});

// Confirmación de cierre de sesión: abre/cierra el modal compartido
document.addEventListener('click', (event) => {
    if (event.target.closest('[data-logout-open]')) {
        event.preventDefault();
        document.getElementById('logout-dialog')?.showModal();
    } else if (event.target.closest('[data-logout-cancel]')) {
        document.getElementById('logout-dialog')?.close();
    }
});

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-note-open]');
    if (opener) {
        const dialog = document.getElementById('note-dialog');
        if (!dialog) return;
        const body = dialog.querySelector('[data-note-body]');
        const heading = dialog.querySelector('[data-note-title]');
        if (heading && opener.dataset.noteTitle) heading.textContent = opener.dataset.noteTitle;
        const note = (opener.dataset.note || '').trim();
        body.textContent = note || (dialog.dataset.empty || '—');
        body.classList.toggle('italic', !note);
        dialog.showModal();
    } else if (event.target.closest('[data-note-close]')) {
        document.getElementById('note-dialog')?.close();
    }
});

// Modales por id: <button data-dialog-open="mi-dialog"> y, dentro, data-dialog-close
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();

        return;
    }

    event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();
});

// Mostrar/ocultar contraseña o PIN (el ojo pasa a ojo tachado al mostrar)
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (toggle) {
        const input = toggle.closest('div').querySelector('input');
        if (!input) return;
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', visible);
        toggle.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !visible);
    }
});

// Buscador del menú lateral: filtra items y oculta secciones sin resultados
document.addEventListener('input', (event) => {
    const filter = event.target.closest('[data-nav-filter]');
    if (!filter) return;

    const query = filter.value.trim().toLowerCase();
    document.querySelectorAll('[data-nav-section]').forEach((section) => {
        let visible = 0;
        section.querySelectorAll('[data-nav-item]').forEach((item) => {
            const match = item.dataset.navName.includes(query);
            item.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        section.classList.toggle('hidden', visible === 0);
    });
});

// Filtro de día del dashboard: al cambiar la fecha, recarga
document.addEventListener('change', (event) => {
    const filter = event.target.closest('[data-day-filter]');
    if (filter) filter.form.submit();
});

// Sidebar off-canvas en móvil
const sidebar = () => document.getElementById('sidebar');
const backdrop = () => document.getElementById('sidebar-backdrop');

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-sidebar-toggle]')) {
        sidebar()?.classList.toggle('-translate-x-full');
        backdrop()?.classList.toggle('hidden');
    } else if (event.target.closest('#sidebar-backdrop')) {
        sidebar()?.classList.add('-translate-x-full');
        backdrop()?.classList.add('hidden');
    }
});

// Menús de acciones (kebab) de las DataTables: panel flotante posicionado con
// `position: fixed` para no quedar recortado por el `overflow-hidden` de la tabla.
(function () {
    const panels = () => document.querySelectorAll('[data-actions-panel]:not(.hidden)');

    const closeAll = () => {
        panels().forEach((panel) => {
            panel.classList.add('hidden');
            panel.style.top = panel.style.left = '';
            panel.closest('[data-actions-menu]')
                ?.querySelector('[data-actions-toggle]')
                ?.setAttribute('aria-expanded', 'false');
        });
    };

    const open = (toggle, panel) => {
        const margin = 8;
        panel.classList.remove('hidden');
        const btn = toggle.getBoundingClientRect();
        const menu = panel.getBoundingClientRect();
        // Alinear el borde derecho del panel con el del botón; que no se salga.
        let left = Math.min(Math.max(btn.right - menu.width, margin), window.innerWidth - menu.width - margin);
        // Debajo del botón; si no cabe, encima.
        let top = btn.bottom + 4;
        if (top + menu.height > window.innerHeight - margin) top = Math.max(margin, btn.top - menu.height - 4);
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
        toggle.setAttribute('aria-expanded', 'true');
    };

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-actions-toggle]');
        if (toggle) {
            event.preventDefault();
            const panel = toggle.closest('[data-actions-menu]').querySelector('[data-actions-panel]');
            const wasOpen = !panel.classList.contains('hidden');
            closeAll();
            if (!wasOpen) open(toggle, panel);
            return;
        }
        closeAll(); // Cualquier otro clic (incluido un item del menú) cierra los menús
    });

    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeAll(); });
    window.addEventListener('resize', closeAll);
    window.addEventListener('scroll', closeAll, true); // captura scrolls de cualquier contenedor
})();

// Select buscable: mejora progresiva de <select data-searchable> en un combobox
// con buscador. El <select> original se oculta pero sigue enviando su valor.
(function () {
    const i18n = {
        es: { search: 'Buscar…', empty: 'Sin resultados' },
        en: { search: 'Search…', empty: 'No results' },
    };
    const t = i18n[document.documentElement.lang] || i18n.en;

    const caret = '<svg class="ss-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';

    const enhance = (select) => {
        if (select.dataset.ssReady) return;
        select.dataset.ssReady = '1';

        const root = document.createElement('div');
        root.className = 'ss-root';
        select.parentNode.insertBefore(root, select);
        root.appendChild(select);
        select.classList.add('ss-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ss-button';
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');
        const value = document.createElement('span');
        value.className = 'ss-value';
        button.appendChild(value);
        button.insertAdjacentHTML('beforeend', caret);

        const panel = document.createElement('div');
        panel.className = 'ss-panel';
        panel.hidden = true;
        const search = document.createElement('input');
        search.type = 'text';
        search.className = 'ss-search';
        search.autocomplete = 'off';
        search.placeholder = t.search;
        const list = document.createElement('ul');
        list.className = 'ss-list';
        list.setAttribute('role', 'listbox');
        panel.append(search, list);
        root.append(button, panel);

        let active = -1;

        // Se leen en cada render, no una vez al construir: hay formularios que rehacen
        // las opciones por JS (el subtipo de ausencia depende del tipo elegido).
        const currentOptions = () => Array.from(select.options)
            .map((o) => ({ value: o.value, label: o.text, dot: o.dataset.dot || '' }));

        // Punto de color opcional: <option data-dot="#16a34a">
        const dotFor = (color) => {
            const dot = document.createElement('span');
            dot.className = 'ss-dot';
            dot.style.background = color;

            return dot;
        };

        const syncButton = () => {
            const sel = select.options[select.selectedIndex];
            value.textContent = sel ? sel.text : '';
            button.querySelector('.ss-dot')?.remove();

            if (sel?.dataset.dot) {
                button.insertBefore(dotFor(sel.dataset.dot), button.querySelector('.ss-caret'));
            }
        };

        const render = () => {
            const all = currentOptions();
            search.classList.toggle('is-hidden', all.length <= 8);
            const q = search.value.trim().toLowerCase();
            const matches = all.filter((o) => o.label.toLowerCase().includes(q));
            list.innerHTML = '';
            active = matches.findIndex((o) => o.value === select.value);
            if (active < 0 && matches.length) active = 0;
            matches.forEach((o, i) => {
                const li = document.createElement('li');
                li.className = 'ss-option' + (o.value === select.value ? ' is-selected' : '') + (i === active ? ' is-active' : '');
                li.textContent = o.label;
                if (o.dot) li.appendChild(dotFor(o.dot));
                li.dataset.value = o.value;
                li.setAttribute('role', 'option');
                list.appendChild(li);
            });
            if (!matches.length) {
                const li = document.createElement('li');
                li.className = 'ss-empty';
                li.textContent = t.empty;
                list.appendChild(li);
            }
        };

        const paint = () => {
            const items = list.querySelectorAll('.ss-option');
            items.forEach((li, i) => li.classList.toggle('is-active', i === active));
            items[active]?.scrollIntoView({ block: 'nearest' });
        };

        const open = () => { panel.hidden = false; button.setAttribute('aria-expanded', 'true'); search.value = ''; render(); search.focus(); };
        const close = () => { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        const choose = (val) => { select.value = val; select.dispatchEvent(new Event('change', { bubbles: true })); syncButton(); close(); button.focus(); };

        button.addEventListener('click', () => (panel.hidden ? open() : close()));
        search.addEventListener('input', render);
        list.addEventListener('click', (e) => {
            const li = e.target.closest('.ss-option');
            if (li) choose(li.dataset.value);
        });
        // El resaltado lo lleva `is-active`, que solo movían las flechas: sin esto
        // pasar el ratón por encima no marcaba nada.
        list.addEventListener('mousemove', (e) => {
            const li = e.target.closest('.ss-option');
            if (! li) return;
            const i = Array.prototype.indexOf.call(list.querySelectorAll('.ss-option'), li);
            if (i !== active) { active = i; paint(); }
        });
        search.addEventListener('keydown', (e) => {
            const count = list.querySelectorAll('.ss-option').length;
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, count - 1); paint(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); paint(); }
            else if (e.key === 'Enter') { e.preventDefault(); const li = list.querySelectorAll('.ss-option')[active]; if (li) choose(li.dataset.value); }
            else if (e.key === 'Escape') { e.preventDefault(); close(); button.focus(); }
        });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); });
        // Para que el botón siga al select cuando se le cambia el valor por código
        select.addEventListener('change', syncButton);

        syncButton();
    };

    document.querySelectorAll('select[data-searchable]').forEach(enhance);
})();

// Subida de avatar: vista previa instantánea y botón de quitar
document.querySelectorAll('[data-avatar-uploader]').forEach((root) => {
    const input = root.querySelector('[data-avatar-input]');
    const preview = root.querySelector('[data-avatar-preview]');
    const fallback = root.querySelector('[data-avatar-fallback]');
    const removeBtn = root.querySelector('[data-avatar-remove]');
    const removeFlag = root.querySelector('[data-avatar-remove-flag]');
    if (!input) return;

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        if (preview) {
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        }
        fallback?.classList.add('hidden');
        removeBtn?.classList.remove('hidden');
        if (removeFlag) removeFlag.value = '0';
    });

    removeBtn?.addEventListener('click', () => {
        input.value = '';
        if (preview) {
            preview.src = '';
            preview.classList.add('hidden');
        }
        fallback?.classList.remove('hidden');
        removeBtn.classList.add('hidden');
        if (removeFlag) removeFlag.value = '1';
    });
});

// Patrón de trabajo (ficha de usuario y configuración): solo se envía el campo del
// modo elegido, para que nunca convivan un conjunto de días fijos y un número rotativo.
document.querySelectorAll('[data-work-pattern]').forEach((root) => {
    const radios = root.querySelectorAll('input[type="radio"]');
    const panels = root.querySelectorAll('[data-pattern-panel]');
    if (!radios.length) return;

    const apply = () => {
        const mode = root.querySelector('input[type="radio"]:checked')?.value;
        panels.forEach((panel) => {
            const active = panel.dataset.patternPanel === mode;
            panel.classList.toggle('hidden', !active);
            panel.querySelectorAll('input').forEach((input) => {
                input.disabled = !active;
            });
        });
    };

    radios.forEach((radio) => radio.addEventListener('change', apply));
    apply();
});

// Pestañas segmentadas: el recuadro del filtro activo se desplaza hasta el pulsado.
document.querySelectorAll('[data-segmented]').forEach((group) => {
    const pill = document.createElement('span');
    pill.className = 'seg-pill seg-pill-still';
    pill.setAttribute('aria-hidden', 'true');
    group.prepend(pill);
    group.classList.add('seg-ready');

    const tabs = () => Array.from(group.children).filter((el) => el !== pill);

    const place = (tab, animate) => {
        if (!tab) {
            pill.hidden = true;
            return;
        }

        pill.hidden = false;
        pill.classList.toggle('seg-pill-still', !animate);
        pill.style.width = `${tab.offsetWidth}px`;
        pill.style.height = `${tab.offsetHeight}px`;
        pill.style.transform = `translate(${tab.offsetLeft}px, ${tab.offsetTop}px)`;
    };

    const placeActive = () => place(group.querySelector('[data-active], [aria-current]'), false);

    placeActive();
    document.fonts?.ready.then(placeActive);
    new ResizeObserver(placeActive).observe(group);

    group.addEventListener('click', (e) => {
        const tab = tabs().find((el) => el.contains(e.target));
        if (tab) place(tab, true);
    });
});


// Reordenar el menú lateral. Pointer Events para que ratón y táctil compartan camino.
// El orden que llega lo revalida el servidor: aquí solo se mueve dentro de la sección.
(function () {
    const nav = document.querySelector('[data-nav]');
    const toggle = document.querySelector('[data-nav-reorder]');
    if (!nav || !toggle) return;

    const bar = nav.querySelector('[data-nav-editbar]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    const sections = () => Array.from(nav.querySelectorAll('[data-nav-section]'));
    const itemsOf = (section) => Array.from(section.querySelectorAll('[data-nav-item]'));

    const send = (method, url, body) => fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
        body: body ? JSON.stringify(body) : undefined,
    });

    const save = () => {
        const order = {};
        sections().forEach((s) => {
            order[s.dataset.navSection] = itemsOf(s).map((i) => i.dataset.navItem);
        });

        return send('PUT', nav.dataset.saveUrl, { order }).then((res) => {
            if (!res.ok) throw new Error(res.status);
        });
    };

    let editing = false;
    const setEditing = (on) => {
        editing = on;
        nav.classList.toggle('nav-reordering', on);
        bar.classList.toggle('hidden', !on);
    };

    // Solo entra: salir sin guardar se comería lo movido sin avisar.
    toggle.addEventListener('click', () => {
        setEditing(true);
        document.querySelector('[data-dropdown-menu]')?.classList.add('hidden');
    });

    nav.querySelector('[data-nav-done]').addEventListener('click', () => {
        save()
            .then(() => {
                setEditing(false);
                window.toast?.(nav.dataset.savedText, 'success');
            })
            .catch(() => window.toast?.(nav.dataset.errorText, 'error'));
    });

    nav.querySelector('[data-nav-reset]').addEventListener('click', () => {
        send('DELETE', nav.dataset.resetUrl).then(() => window.location.reload());
    });

    // En modo edición la fila no navega: es lo que se está ordenando.
    nav.addEventListener('click', (event) => {
        if (editing && event.target.closest('[data-nav-item]')) event.preventDefault();
    });

    // Un clon sigue al puntero y el original queda de hueco: así el salto de posición
    // se ve mientras se arrastra, no solo al soltar.
    let drag = null;

    nav.addEventListener('pointerdown', (event) => {
        if (!editing || event.button > 0) return;

        const row = event.target.closest('[data-nav-item]');
        if (!row) return;

        event.preventDefault();
        row.setPointerCapture(event.pointerId);

        const box = row.getBoundingClientRect();
        const ghost = row.cloneNode(true);
        ghost.classList.add('is-ghost');
        ghost.style.width = `${box.width}px`;
        ghost.style.left = `${box.left}px`;
        ghost.style.top = `${box.top}px`;
        document.body.appendChild(ghost);
        row.classList.add('is-dragging');

        drag = { row, ghost, offsetY: event.clientY - box.top, section: row.parentNode };
    });

    nav.addEventListener('pointermove', (event) => {
        if (!drag) return;

        drag.ghost.style.top = `${event.clientY - drag.offsetY}px`;

        const siblings = itemsOf(drag.section).filter((el) => el !== drag.row);
        const before = siblings.find((el) => {
            const box = el.getBoundingClientRect();

            return event.clientY < box.top + box.height / 2;
        });

        drag.section.insertBefore(drag.row, before ?? null);
    });

    const endDrag = () => {
        if (!drag) return;

        drag.ghost.remove();
        drag.row.classList.remove('is-dragging');
        drag = null;
    };

    nav.addEventListener('pointerup', endDrag);
    nav.addEventListener('pointercancel', endDrag);
})();
