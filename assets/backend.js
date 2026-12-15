/*
 * fluid_columns – Backend „Inhalte bearbeiten“
 *
 * - Ansicht „Spalten“: Die Blöcke eines Layouts stehen nebeneinander in ihren Spalten (Breiten aus dem Raster).
 *   „Untereinander“ zeigt sie wie gewohnt in der Liste. Die Wahl gilt für alle Layouts und bleibt gespeichert.
 * - Bearbeiten oder Neuanlegen eines Spaltenblocks: Das Formular öffnet sich in einem Dialog über den Spalten,
 *   die Spalten bleiben nebeneinander. Esc und ✕ wirken wie „Abbrechen“.
 * - „Block in Spalte N hinzufügen“: Modulauswahl wie im Core (Fragment module_select.php, bzw. module_organizer).
 * - Raster mit verstellbaren Breiten: Greifer zwischen den Spalten. Rastet in Einheiten ein (meist Zwölftel), die
 *   Nachbarspalte gleicht aus. Pfeiltasten je eine Einheit, Pos1/Ende bis zum Anschlag, Doppelklick oder Entf =
 *   Breiten des Rasters. Gespeichert wird sofort (Tastatur: kurz nach der letzten Änderung).
 * - Blöcke am Kopf ziehen: innerhalb einer Spalte umsortieren oder in eine andere Spalte desselben Spalten-Blocks.
 * Ohne Script: Blöcke untereinander, wie im Core.
 */
(() => {
    const KEY = 'fluid_columns_view';
    const view = () => localStorage.getItem(KEY) || 'grid';



    // Werkzeugleiste eines Spaltenblocks: Bearbeiten, Status, ↑ ↓ bleiben sichtbar, der Rest kommt in „⋯“.
    // Die Original-Knöpfe wandern ins Menü (Bestätigung beim Löschen, bloecks-Kopieren usw. funktionieren weiter).
    const MORE = '.fc-be-btn, .bloecks-copy, .bloecks-cut, .bloecks-paste, .btn-delete';
    const SHORT = [['bloecks-copy', 'Kopieren'], ['bloecks-cut', 'Ausschneiden'], ['bloecks-paste', 'Einfügen']];
    const compact = (li) => {
        const options = li.querySelector('header .rex-panel-options');
        if (!options || options.querySelector('.fc-be-more')) return;
        const moved = [...options.querySelectorAll(MORE)].sort((a, b) => a.classList.contains('btn-delete') - b.classList.contains('btn-delete'));
        if (!moved.length) return;
        const group = document.createElement('div');
        group.className = 'btn-group btn-group-xs fc-be-more';
        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'btn btn-default dropdown-toggle';
        toggle.setAttribute('data-toggle', 'dropdown');
        toggle.setAttribute('aria-haspopup', 'true');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('title', 'Weitere Aktionen');
        toggle.innerHTML = '<span aria-hidden="true">⋯</span><span class="sr-only">Weitere Aktionen</span>';
        const menu = document.createElement('ul');
        menu.className = 'dropdown-menu dropdown-menu-right';
        moved.forEach((btn) => {
            const label = btn.querySelector('.sr-only')?.textContent.trim();
            const text = btn.textContent.trim();
            if (!text || text === label) {
                // nur Symbol: sichtbaren Text ergänzen. bloecks-Knöpfe bekommen einen kurzen Namen,
                // ein langer Titel (Herkunft beim Einfügen) steht klein darunter
                const title = btn.getAttribute('title') || '';
                const short = SHORT.find(([cls]) => btn.classList.contains(cls))?.[1];
                const span = document.createElement('span');
                span.textContent = ' ' + (short || title || label || '');
                btn.querySelector('.sr-only')?.remove();
                btn.append(span);
                if (short && title.length > 30) {
                    const hint = document.createElement('small');
                    hint.className = 'fc-be-more-hint';
                    hint.textContent = title;
                    btn.append(hint);
                }
            }
            if (btn.classList.contains('btn-delete')) {
                const divider = document.createElement('li');
                divider.className = 'divider';
                divider.setAttribute('role', 'separator');
                menu.append(divider);
            }
            const item = document.createElement('li');
            item.append(btn);
            menu.append(item);
        });
        group.append(toggle, menu);
        options.querySelectorAll('.btn-group').forEach((g) => { if (!g.children.length) g.remove(); });
        const move = options.querySelector('.btn-move')?.closest('.btn-group');
        if (move) move.before(group); else options.append(group);
    };

    // Spaltenzuordnung („→ Spalte N“, „Aus den Spalten lösen“) als ein Dropdown statt einzelner Knöpfe.
    // In den Spalten stehen die Knöpfe schon im „⋯“-Menü (compact), dort bleibt es dabei.
    const colMenus = () => {
        document.querySelectorAll('.rex-panel-options').forEach((options) => {
            const buttons = [...options.querySelectorAll('.fc-be-col')].filter((b) => !b.closest('.dropdown-menu'));
            if (!buttons.length) return;
            const text = buttons[0].dataset.fcColmenu || 'Spalte';
            const group = document.createElement('div');
            group.className = 'btn-group btn-group-xs fc-be-more fc-be-colmenu';
            const toggle = document.createElement('button');
            toggle.type = 'button';
            toggle.className = 'btn btn-default dropdown-toggle';
            toggle.setAttribute('data-toggle', 'dropdown');
            toggle.setAttribute('aria-haspopup', 'true');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.innerHTML = '<i class="rex-icon fa-columns" aria-hidden="true"></i> <span></span> <span class="caret"></span>';
            toggle.querySelector('span').textContent = text;
            const menu = document.createElement('ul');
            menu.className = 'dropdown-menu dropdown-menu-right';
            const first = buttons[0].closest('.btn-group');
            buttons.forEach((btn) => {
                const label = btn.querySelector('.sr-only');
                if (label) {
                    // nur Symbol („Aus den Spalten lösen“): im Menü mit Text und abgesetzt
                    const span = document.createElement('span');
                    span.textContent = ' ' + label.textContent.trim();
                    label.remove();
                    btn.append(span);
                    const divider = document.createElement('li');
                    divider.className = 'divider';
                    divider.setAttribute('role', 'separator');
                    menu.append(divider);
                }
                const item = document.createElement('li');
                item.append(btn);
                menu.append(item);
            });
            group.append(toggle, menu);
            if (first?.isConnected && first.parentNode) first.before(group); else options.append(group);
            options.querySelectorAll('.btn-group').forEach((g) => { if (!g.children.length) g.remove(); });
        });
    };

    // bloecks mit Ablageflächen: bloecks zieht auch in, aus und zwischen den Spalten – dann kein eigenes Ziehen
    const zones = () => !!(window.rex?.bloecks?.enable_drag_drop && rex.bloecks.dropzones && rex.fluid_columns_bloecks_groups !== false && !document.getElementById('REX_FORM'));
    const wrapperOf = (li) => li.closest('li.bloecks-dragdrop, li.fc-be-nodrag');
    const pin = (wrap, on) => wrap?.classList.replace(on ? 'bloecks-dragdrop' : 'fc-be-nodrag', on ? 'fc-be-nodrag' : 'bloecks-dragdrop');
    const refreshBloecks = () => { if (zones() && window.BLOECKS?.init) { BLOECKS.destroy(); BLOECKS.init(); } };

    const build = (layoutLi) => {
        const id = layoutLi.dataset.fcLayout;
        if (document.querySelector(`[data-fc-grid="${id}"]`)) return;
        const widths = (layoutLi.dataset.fcWidths || '1').split(',').map((w) => Math.max(1, +w || 1));
        const preview = layoutLi.querySelector(`[data-fc-preview="${id}"]`);
        const items = [...document.querySelectorAll(`li[data-fc-parent="${id}"]`)];

        const row = document.createElement('li');
        row.className = 'fc-be-gridrow';
        row.dataset.fcGrid = id;
        const grid = document.createElement('div');
        grid.className = 'fc-be-grid';
        grid.style.gridTemplateColumns = widths.map((w) => `minmax(0, ${w}fr)`).join(' ');
        const lists = widths.map((w, i) => {
            const col = document.createElement('div');
            col.className = `fc-be-gcol fc-be-col-${i + 1}`;
            const label = document.createElement('div');
            label.className = 'fc-be-gcol-label';
            label.textContent = preview?.querySelector(`[data-fc-col="${i + 1}"] strong`)?.textContent || `Spalte ${i + 1}`;
            const ul = document.createElement('ul');
            ul.className = 'rex-slices fc-be-gcol-list';
            if (zones()) {
                ul.dataset.bloecksDropzone = `fluid_columns:${id}:${i + 1}`;
                ul.dataset.bloecksReject = '.fc-be-layout, .fc-be-excluded';
            }
            const foot = document.createElement('div');
            foot.className = 'fc-be-gcol-foot';
            const add = preview?.querySelector(`[data-fc-col="${i + 1}"] [data-fc-add]`);
            if (add) foot.append(add);
            col.append(label, ul, foot);
            grid.append(col);
            return ul;
        });
        row.originalOrder = [];
        items.forEach((li) => {
            const list = lists[Math.min(widths.length, +li.dataset.fcCol || 1) - 1];
            if (li.querySelector('#REX_FORM')) {
                // wird gerade bearbeitet: bleibt im DOM an seinem Platz (Editoren wie TinyMCE vertragen kein Verschieben)
                const ph = document.createElement('li');
                ph.className = 'fc-be-placeholder';
                ph.textContent = `„${li.querySelector('.rex-section-title, .panel-title')?.textContent.trim() || 'Block'}“ wird bearbeitet …`;
                list.append(ph);
                return;
            }
            // mit Ablageflächen wandert der bloecks-Wrapper mit (er enthält auch die Einfügestelle davor)
            const unit = zones() ? (wrapperOf(li) || li) : li;
            if (!row.originalOrder.includes(unit)) {
                row.originalOrder.push(unit);
                list.append(unit);
            }
            if (unit !== li) pin(unit, false);
            compact(li);
        });
        lists.forEach((ul) => {
            if (!ul.querySelector('li.rex-slice-output')) {
                const empty = document.createElement('p');
                empty.className = 'fc-be-empty';
                empty.textContent = preview?.querySelector('.fc-be-empty')?.textContent || '–';
                ul.before(empty);
            }
        });
        row.append(grid);
        layoutLi.after(row);
        layoutLi.classList.add('fc-be-is-grid');
        grips(layoutLi, row, grid);
        if (!zones()) sortable(layoutLi, row, grid, lists);
    };

    // ------------------------------------------------------------------ Greifer für die Spaltenbreiten
    const grips = (layoutLi, row, grid) => {
        const steps = +layoutLi.dataset.fcSteps;
        const api = layoutLi.dataset.fcApi;
        const cols = [...grid.querySelectorAll(':scope > .fc-be-gcol')];
        if (!steps || !api || cols.length < 2) return;
        const base = layoutLi.dataset.fcDefault.split(',').map(Number);
        let units = layoutLi.dataset.fcWidths.split(',').map(Number);
        let saved = [...units];
        const MIN = 1;

        grid.classList.add('fc-be-grid--resizable');
        const status = document.createElement('p');
        status.className = 'fc-be-gridstatus';
        status.setAttribute('role', 'status');
        row.append(status);
        const sizes = cols.map((col) => {
            const span = document.createElement('span');
            span.className = 'fc-be-gcol-size';
            col.querySelector('.fc-be-gcol-label')?.append(span);
            return span;
        });

        const handles = cols.slice(0, -1).map((col, i) => {
            const h = document.createElement('div');
            h.className = 'fc-be-grip';
            h.tabIndex = 0;
            h.setAttribute('role', 'separator');
            h.setAttribute('aria-orientation', 'vertical');
            h.setAttribute('aria-label', `Breite von Spalte ${i + 1} und ${i + 2}`);
            h.title = 'Ziehen oder Pfeiltasten: Breite ändern · Doppelklick oder Entf: Breiten des Rasters';
            grid.append(h);
            return h;
        });

        const place = () => {
            const g = grid.getBoundingClientRect();
            handles.forEach((h, i) => {
                const a = cols[i].getBoundingClientRect();
                const b = cols[i + 1].getBoundingClientRect();
                h.style.left = `${(a.right + b.left) / 2 - g.left}px`;
            });
        };
        const show = (w) => {
            grid.style.gridTemplateColumns = w.map((n) => `minmax(0, ${n}fr)`).join(' ');
            sizes.forEach((s, i) => { s.textContent = `${w[i]}/${steps}`; });
            handles.forEach((h, i) => {
                const pair = w[i] + w[i + 1];
                h.setAttribute('aria-valuemin', MIN);
                h.setAttribute('aria-valuemax', pair - MIN);
                h.setAttribute('aria-valuenow', w[i]);
                h.setAttribute('aria-valuetext', `Spalte ${i + 1}: ${w[i]}/${steps}, Spalte ${i + 2}: ${w[i + 1]}/${steps}`);
            });
            grid.classList.toggle('fc-be-grid--custom', w.join() !== base.join());
            place();
        };
        const say = (msg, error) => {
            status.textContent = msg;
            status.classList.toggle('fc-be-gridstatus--error', !!error);
        };

        let timer = 0;
        const save = async (w) => {
            const body = new URLSearchParams({ fc_widths: w.join() === base.join() ? '' : w.join(',') });
            try {
                const r = await fetch(api, { method: 'POST', body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await r.json().catch(() => null);
                if (!r.ok || !data?.ok) throw new Error(data?.message || 'Nicht gespeichert – bitte die Seite neu laden.');
                saved = data.widths || w;
                layoutLi.dataset.fcWidths = saved.join(',');
                // Vorschau im Layout-Block (Ansicht „Untereinander“) mitziehen
                layoutLi.querySelectorAll('.fc-be-preview-col').forEach((c, i) => { c.style.flexGrow = saved[i] || 1; });
                say(data.message);
            } catch (e) {
                units = [...saved];
                show(units);
                say(e.message, true);
            }
        };
        const set = (w, delay) => {
            units = w;
            show(units);
            clearTimeout(timer);
            timer = setTimeout(() => { if (units.join() !== saved.join()) save([...units]); }, delay);
        };

        handles.forEach((h, i) => {
            let drag = null;
            h.addEventListener('pointerdown', (e) => {
                if (e.button !== 0) return;
                e.preventDefault();
                h.setPointerCapture(e.pointerId);
                h.focus({ preventScroll: true });
                const a = cols[i].getBoundingClientRect();
                const b = cols[i + 1].getBoundingClientRect();
                const pair = units[i] + units[i + 1];
                drag = { left: a.left, unit: (a.width + b.width) / pair, pair, w: [...units] };
                grid.classList.add('fc-be-grid--dragging');
            });
            h.addEventListener('pointermove', (e) => {
                if (!drag) return;
                const n = Math.max(MIN, Math.min(drag.pair - MIN, Math.round((e.clientX - drag.left) / drag.unit)));
                if (n === drag.w[i]) return;
                drag.w = [...units];
                drag.w[i] = n;
                drag.w[i + 1] = drag.pair - n;
                show(drag.w);
            });
            const end = (commit) => {
                if (!drag) return;
                const w = drag.w;
                drag = null;
                grid.classList.remove('fc-be-grid--dragging');
                if (commit && w.join() !== units.join()) set(w, 0); else show(units);
            };
            h.addEventListener('pointerup', () => end(true));
            h.addEventListener('pointercancel', () => end(false));
            h.addEventListener('lostpointercapture', () => end(true));
            h.addEventListener('dblclick', () => set([...base], 0));
            h.addEventListener('keydown', (e) => {
                const pair = units[i] + units[i + 1];
                const step = { ArrowLeft: -1, ArrowDown: -1, ArrowRight: 1, ArrowUp: 1 }[e.key];
                let n = null;
                if (step) n = units[i] + step;
                else if (e.key === 'Home') n = MIN;
                else if (e.key === 'End') n = pair - MIN;
                else if (e.key === 'Delete' || e.key === 'Backspace') { e.preventDefault(); set([...base], 0); return; }
                if (null === n) return;
                e.preventDefault();
                n = Math.max(MIN, Math.min(pair - MIN, n));
                if (n === units[i]) return;
                const w = [...units];
                w[i] = n;
                w[i + 1] = pair - n;
                set(w, 600);
            });
        });

        show(units);
        if (window.ResizeObserver) new ResizeObserver(place).observe(grid);
        else window.addEventListener('resize', place);
    };

    // ------------------------------------------------------------------ Ziehen in und zwischen den Spalten
    // Ohne Bibliothek, mit Pointer-Events (Maus, Stift, Touch): Block am Kopf greifen, ein Platzhalter zeigt die
    // Zielstelle in einer der Spalten desselben Spalten-Blocks. Esc bricht ab, am Fensterrand wird gescrollt.
    // Nach dem Ablegen speichert die API Reihenfolge und Spalten, dann lädt die Seite neu (Menüs und Vorschau passen
    // so sicher zum neuen Stand). Aus dem Spalten-Block heraus geht es nicht – dafür gibt es „Aus den Spalten lösen“.
    const NO_DRAG = 'a, button, input, select, textarea, label, .btn, .dropdown-menu, [data-toggle], [contenteditable]';
    const sortable = (layoutLi, row, grid, lists) => {
        const api = layoutLi.dataset.fcOrder;
        if (!api || document.getElementById('REX_FORM')) return;
        grid.classList.add('fc-be-grid--sortable');
        let status = row.querySelector('.fc-be-gridstatus');
        if (!status) {
            status = document.createElement('p');
            status.className = 'fc-be-gridstatus';
            status.setAttribute('role', 'status');
            row.append(status);
        }
        const snapshot = () => lists.map((ul) => [...ul.querySelectorAll(':scope > li.fc-be-child')]
            .map((li) => (/^slice(\d+)$/.exec(li.id) || [])[1]).filter(Boolean));

        const save = async (order) => {
            const body = new URLSearchParams({ fc_order: JSON.stringify(Object.fromEntries(order.map((ids, i) => [i + 1, ids]))) });
            try {
                const r = await fetch(api, { method: 'POST', body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await r.json().catch(() => null);
                if (!r.ok || !data?.ok) throw new Error(data?.message || 'Nicht gespeichert – bitte die Seite neu laden.');
                status.textContent = data.message;
                sessionStorage.setItem('fluid_columns_scroll', String(window.scrollY));
                window.location.reload();
            } catch (e) {
                status.textContent = e.message;
                status.classList.add('fc-be-gridstatus--error');
                setTimeout(() => window.location.reload(), 2500);
            }
        };

        // Zielstelle: Spalte unter dem Zeiger (waagerecht), darin vor dem ersten Block, dessen Mitte tiefer liegt
        const target = (x, y, placeholder) => {
            const ul = lists.find((l) => {
                const r = l.closest('.fc-be-gcol').getBoundingClientRect();
                return x >= r.left && x <= r.right;
            });
            if (!ul) return null;
            const before = [...ul.querySelectorAll(':scope > li.fc-be-child')].find((li) => {
                if (li.classList.contains('fc-be-dragging')) return false;
                const r = li.getBoundingClientRect();
                return y < r.top + r.height / 2;
            });
            return { ul, before: before || null, same: before === placeholder };
        };

        const HEADER = 'li.fc-be-child header.panel-heading, li.fc-be-child .rex-section-header';
        // bloecks zieht ganze Blöcke am .panel-heading – innerhalb des Rasters übernehmen wir, damit nicht der
        // Spalten-Block selbst mitwandert (Ereignis erreicht bloecks' Sortable dann gar nicht erst)
        ['mousedown', 'touchstart'].forEach((type) => grid.addEventListener(type, (e) => {
            if (e.target.closest(HEADER) && !e.target.closest(NO_DRAG)) e.stopPropagation();
        }));
        grid.addEventListener('pointerdown', (e) => {
            const header = e.target.closest(HEADER);
            if (!header || e.target.closest(NO_DRAG) || !grid.contains(header)) return;
            e.stopPropagation();
            if (e.button !== 0) return;
            const li = header.closest('li.fc-be-child');
            const start = { x: e.clientX, y: e.clientY };
            const before = snapshot();
            let drag = null;
            let scrollTimer = 0;
            let lastY = e.clientY;

            const begin = () => {
                const r = li.getBoundingClientRect();
                const placeholder = document.createElement('li');
                placeholder.className = 'fc-be-drop';
                placeholder.style.height = `${r.height}px`; // genau so groß wie der Block: nichts springt beim Anheben
                const cs = getComputedStyle(li);
                placeholder.style.margin = `${cs.marginTop} 0 ${cs.marginBottom}`;
                placeholder.setAttribute('aria-hidden', 'true');
                li.after(placeholder);
                li.classList.add('fc-be-dragging');
                Object.assign(li.style, { position: 'fixed', left: `${r.left}px`, top: `${r.top}px`, width: `${r.width}px`, zIndex: 1040, pointerEvents: 'none' });
                grid.style.minHeight = `${grid.offsetHeight}px`; // Spalten-Block schrumpft beim Verschieben nicht
                grid.classList.add('fc-be-grid--sorting');
                drag = { placeholder, dx: start.x - r.left, dy: start.y - r.top };
            };
            const move = (ev) => {
                if (!drag) {
                    if (Math.hypot(ev.clientX - start.x, ev.clientY - start.y) < 6) return;
                    begin();
                }
                ev.preventDefault();
                lastY = ev.clientY;
                li.style.left = `${ev.clientX - drag.dx}px`;
                li.style.top = `${ev.clientY - drag.dy}px`;
                const t = target(ev.clientX, ev.clientY, drag.placeholder);
                if (t && !t.same) {
                    if (t.before) t.before.before(drag.placeholder); else t.ul.append(drag.placeholder);
                }
            };
            // am oberen/unteren Fensterrand weiter scrollen
            scrollTimer = setInterval(() => {
                if (!drag) return;
                const edge = 60;
                if (lastY < edge) window.scrollBy(0, -12);
                else if (lastY > window.innerHeight - edge) window.scrollBy(0, 12);
            }, 30);
            const finish = (commit) => {
                clearInterval(scrollTimer);
                document.removeEventListener('pointermove', move);
                document.removeEventListener('pointerup', up);
                document.removeEventListener('pointercancel', cancel);
                document.removeEventListener('keydown', key, true);
                if (!drag) return;
                if (commit) drag.placeholder.replaceWith(li); else drag.placeholder.remove();
                li.classList.remove('fc-be-dragging');
                li.removeAttribute('style');
                grid.classList.remove('fc-be-grid--sorting');
                grid.style.minHeight = '';
                // Klick nach dem Ziehen nicht als Klick auf den Kopf werten
                li.addEventListener('click', (c) => { c.stopPropagation(); c.preventDefault(); }, { capture: true, once: true });
                const after = snapshot();
                if (commit && JSON.stringify(after) !== JSON.stringify(before)) save(after);
            };
            const up = () => finish(true);
            const cancel = () => finish(false);
            const key = (k) => { if (k.key === 'Escape') { k.preventDefault(); k.stopPropagation(); finish(false); } };
            document.addEventListener('pointermove', move, { passive: false });
            document.addEventListener('pointerup', up);
            document.addEventListener('pointercancel', cancel);
            document.addEventListener('keydown', key, true);
        });
    };

    const unbuild = (layoutLi) => {
        const id = layoutLi.dataset.fcLayout;
        const row = document.querySelector(`[data-fc-grid="${id}"]`);
        if (!row) return;
        const preview = layoutLi.querySelector(`[data-fc-preview="${id}"]`);
        row.querySelectorAll('.fc-be-gcol').forEach((col, i) => {
            const add = col.querySelector('[data-fc-add]');
            const target = preview?.querySelector(`[data-fc-col="${i + 1}"]`);
            if (add && target) target.append(add);
        });
        let anchor = row;
        (row.originalOrder || []).forEach((li) => {
            if (!li.querySelector('#REX_FORM')) anchor.after(li);
            if (li.matches('li.bloecks-dragdrop')) pin(li, true); // in der Liste werden Spaltenblöcke nicht einzeln gezogen
            anchor = li;
        });
        row.remove();
        layoutLi.classList.remove('fc-be-is-grid');
    };

    const apply = () => {
        const mode = view();
        document.querySelectorAll('li.fc-be-layout.rex-slice-output').forEach((li) => (mode === 'grid' ? build(li) : unbuild(li)));
        refreshBloecks();
        document.querySelectorAll('[data-fc-view]').forEach((b) => {
            const on = b.dataset.fcView === mode;
            b.classList.toggle('active', on);
            b.setAttribute('aria-pressed', String(on));
        });
    };

    document.addEventListener('click', (event) => {
        const b = event.target.closest?.('[data-fc-view]');
        if (!b) return;
        localStorage.setItem(KEY, b.dataset.fcView);
        apply();
    });

    // Formular eines Spaltenblocks (bearbeiten) oder eines neuen Blocks für eine Spalte als Dialog über den Spalten.
    // Das Formular bleibt im DOM an seinem Platz; nur die Darstellung ist ein Dialog (CSS), damit Editoren und Widgets
    // so funktionieren wie sonst auch.
    const dialog = () => {
        // nach dem Speichern lädt REDAXO nur den Inhalt neu (PJAX): Scroll-Sperre des alten Dialogs aufheben
        if (!document.querySelector('.fc-be-modal')) document.documentElement.classList.remove('fc-be-has-modal');
        if (view() !== 'grid' || document.querySelector('.fc-be-modal')) return;
        const form = document.getElementById('REX_FORM');
        const li = form?.closest('li.rex-slice');
        if (!li) return;
        const params = new URL(location.href).searchParams;
        const newCol = params.get('function') === 'add' ? +params.get('fc_col') : 0;
        if (!li.dataset.fcParent && !newCol) return;

        const title = li.querySelector('.rex-section-title, .panel-title')?.textContent.trim() || 'Block';
        const back = () => {
            const abort = [...form.querySelectorAll('a[href]')].find((a) => /abbrechen|cancel|abort/i.test(a.textContent + ' ' + a.className));
            if (abort) { location.href = abort.href; return; }
            const u = new URL(location.href);
            ['function', 'module_id', 'fc_col', 'fc_layout'].forEach((k) => u.searchParams.delete(k));
            location.href = u.href;
        };

        const backdrop = document.createElement('div');
        backdrop.className = 'fc-be-backdrop';
        const bar = document.createElement('div');
        bar.className = 'fc-be-dialog-bar';
        const strong = document.createElement('strong');
        strong.id = 'fc-be-dialog-title';
        strong.textContent = newCol ? `Neu in Spalte ${newCol}: ${title}` : (li.dataset.fcLabel ? `${li.dataset.fcLabel}: ${title}` : title);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'fc-be-dialog-close';
        close.setAttribute('aria-label', 'Schließen (wie Abbrechen)');
        close.textContent = '✕';
        close.addEventListener('click', back);
        bar.append(strong, close);

        li.classList.add('fc-be-modal');
        li.setAttribute('role', 'dialog');
        li.setAttribute('aria-modal', 'true');
        li.setAttribute('aria-labelledby', 'fc-be-dialog-title');
        li.prepend(bar);
        li.before(backdrop);
        document.documentElement.classList.add('fc-be-has-modal');
        // Esc wie „Abbrechen“ – nicht, solange ein Widget eigene Fenster offen hat (Medien-/Linkauswahl, TinyMCE-Dialoge …)
        // nur sichtbare zählen: manche Widgets (z. B. linkmap) lassen ihr Fenster versteckt im DOM
        const visible = (el) => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
        const busy = () => [...document.querySelectorAll('dialog[open], .modal.in, .modal.show, .tox-dialog, .tox-menu, .dropdown-menu.open, .bootstrap-select.open, [aria-modal="true"]:not(.fc-be-modal)')].some(visible);
        const onKey = (e) => {
            if (!li.isConnected) { document.removeEventListener('keydown', onKey); return; }
            if (e.key === 'Escape' && !e.defaultPrevented && !busy()) back();
        };
        document.addEventListener('keydown', onKey);
        if (location.hash) history.replaceState(history.state, '', location.pathname + location.search);
        li.scrollTop = 0;
        setTimeout(() => form.querySelector('input:not([type=hidden]), select, textarea')?.focus({ preventScroll: true }), 50);
    };

    // bloecks Drag & Drop: Blöcke einer Gruppe werden nicht einzeln gezogen, sie laufen mit ihrem Layout mit
    // Älteres bloecks ohne Gruppen-Unterstützung: auch Layouts nicht ziehen (die Blöcke liefen nicht mit)
    const pinChildren = () => {
        const groups = !window.rex || rex.fluid_columns_bloecks_groups !== false;
        document.querySelectorAll(groups ? 'li.fc-be-child' : 'li.fc-be-child, li.fc-be-layout').forEach((li) => {
            const wrap = document.querySelector('li.bloecks-dragdrop[data-slice-id="' + li.id.replace('slice', '') + '"]');
            if (wrap) wrap.classList.replace('bloecks-dragdrop', 'fc-be-nodrag');
        });
    };

    // bloecks zieht: Höhe der Spalten-Blöcke einfrieren – verlässt ein Block eine Spalte, schrumpft der Bereich sonst
    // schon vor dem Ablegen und die Seite springt
    document.addEventListener('bloecks:dragstart', () => {
        document.querySelectorAll('.fc-be-grid').forEach((g) => { g.style.minHeight = `${g.offsetHeight}px`; });
    });
    document.addEventListener('bloecks:dragend', () => {
        document.querySelectorAll('.fc-be-grid').forEach((g) => { g.style.minHeight = ''; });
    });

    const init = () => {
        pinChildren();
        // nach dem Ziehen in den Spalten: an derselben Stelle weiter
        const y = sessionStorage.getItem('fluid_columns_scroll');
        if (null !== y) {
            sessionStorage.removeItem('fluid_columns_scroll');
            requestAnimationFrame(() => window.scrollTo(0, +y));
        }
        apply();
        colMenus();
        dialog();
    };
    if (window.jQuery) {
        window.jQuery(document).on('rex:ready', init);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
