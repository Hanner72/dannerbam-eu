/* dannerbam.eu – Frontend (ohne Abhängigkeiten) */
(() => {
    'use strict';
    const $ = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];
    const url = (route) => APP.base + '/index.php?r=' + route;

    // ── Mobile-Navigation ────────────────────────────────
    const toggle = $('[data-nav-toggle]');
    toggle?.addEventListener('click', () => {
        const open = $('[data-nav]').classList.toggle('open');
        toggle.setAttribute('aria-expanded', open);
    });

    // ── Bestätigungen ────────────────────────────────────
    document.addEventListener('submit', (e) => {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-confirm-btn]');
        if (b && !confirm(b.dataset.confirmBtn)) e.preventDefault();
    });

    // ── 2-Klick-Lösung für YouTube & Instagram (DSGVO) ───
    // Zustimmung gilt für die aktuelle Browser-Sitzung.
    const consent = {
        has: (k) => sessionStorage.getItem('consent_' + k) === '1',
        give: (k) => sessionStorage.setItem('consent_' + k, '1'),
    };
    function loadYouTube(box, autoplay) {
        const id = box.dataset.yt;
        box.innerHTML = `<iframe src="https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?rel=0${autoplay ? '&autoplay=1' : ''}"
            title="${box.dataset.title || 'YouTube'}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>`;
    }
    let instaScript = false;
    function loadInstagram(box) {
        box.classList.add('loaded');
        box.innerHTML = `<blockquote class="instagram-media" data-instgrm-permalink="${box.dataset.insta}" data-instgrm-version="14"></blockquote>`;
        if (!instaScript) {
            instaScript = true;
            const s = document.createElement('script');
            s.src = 'https://www.instagram.com/embed.js';
            s.async = true;
            document.body.appendChild(s);
        } else {
            window.instgrm?.Embeds.process();
        }
    }
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-consent-accept]');
        if (!btn) return;
        e.preventDefault();
        const kind = btn.dataset.consentAccept;
        consent.give(kind);
        const box = btn.closest('[data-consent]');
        if (kind === 'youtube') loadYouTube(box, true);
        if (kind === 'instagram') $$('[data-consent="instagram"]').forEach(loadInstagram);
    });
    if (consent.has('instagram')) $$('[data-consent="instagram"]').forEach(loadInstagram);

    // ── Produktseite: Umschalter Bilder / 3D ─────────────
    $$('[data-media]').forEach((m) => {
        const tabs = $$('[data-media-tab]', m);
        tabs.forEach((t) => t.addEventListener('click', () => {
            tabs.forEach((x) => x.classList.toggle('active', x === t));
            $$('[data-media-pane]', m).forEach((p) => { p.hidden = p.dataset.mediaPane !== t.dataset.mediaTab; });
        }));
    });

    // ── Galerie / Lightbox ───────────────────────────────
    $$('[data-gallery]').forEach((g) => {
        const main = $('[data-gallery-main]', g);
        $$('[data-gallery-item]', g).forEach((a, i) => {
            if (i === 0 && main) a.classList.add('active');
            a.addEventListener('click', (e) => {
                e.preventDefault();
                if (main) {
                    main.src = a.href;
                    $$('[data-gallery-item]', g).forEach((x) => x.classList.toggle('active', x === a));
                } else {
                    openLightbox(a.href);
                }
            });
        });
        main?.addEventListener('click', () => openLightbox(main.src));
        if (main) main.style.cursor = 'zoom-in';
    });
    function openLightbox(src) {
        const lb = document.createElement('div');
        lb.className = 'lightbox';
        lb.innerHTML = `<img src="${src}" alt="">`;
        lb.addEventListener('click', () => lb.remove());
        document.addEventListener('keydown', function esc(e) { if (e.key === 'Escape') { lb.remove(); document.removeEventListener('keydown', esc); } });
        document.body.appendChild(lb);
    }

    // ── Markdown-Editor ──────────────────────────────────
    $$('.editor').forEach((ed) => {
        const ta = $('textarea', ed);
        const prev = $('.editor-preview', ed);
        $$('[data-md]', ed).forEach((b) => b.addEventListener('click', () => {
            const [pre, post = ''] = b.dataset.md.replace(/\\n/g, '\n').split('|');
            const s = ta.selectionStart, en = ta.selectionEnd;
            const sel = ta.value.slice(s, en);
            ta.setRangeText(pre + sel + post, s, en, 'end');
            if (!sel) ta.selectionStart = ta.selectionEnd = s + pre.length;
            ta.focus();
        }));
        $('[data-preview]', ed)?.addEventListener('click', async (e) => {
            const btn = e.currentTarget;
            if (!prev.hidden) {
                prev.hidden = true; ta.hidden = false; btn.textContent = 'Vorschau';
                return;
            }
            const fd = new FormData();
            fd.append('_csrf', APP.csrf);
            fd.append('body', ta.value);
            const r = await fetch(url('forum/preview'), { method: 'POST', body: fd });
            prev.innerHTML = r.ok ? await r.text() : '<p class="muted">Vorschau nicht verfügbar (angemeldet?)</p>';
            prev.style.minHeight = ta.offsetHeight + 'px';
            prev.hidden = false; ta.hidden = true; btn.textContent = 'Bearbeiten';
        });
    });

    // ── Datei-Upload mit Drag & Drop + Fortschritt (Admin) ──
    const dz = $('[data-dropzone]');
    if (dz) {
        const input = $('[data-dropzone-input]', dz);
        const list = $('[data-dropzone-list]', dz);
        const dt = new DataTransfer();
        const render = () => {
            list.innerHTML = [...dt.files].map((f) => `${f.name} (${(f.size / 1048576).toFixed(1)} MB)`).join('<br>');
            input.files = dt.files;
        };
        input.addEventListener('change', () => { [...input.files].forEach((f) => { if (![...dt.files].some((x) => x.name === f.name)) dt.items.add(f); }); render(); });
        ['dragenter', 'dragover'].forEach((ev) => dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.add('drag'); }));
        ['dragleave', 'drop'].forEach((ev) => dz.addEventListener(ev, (e) => { e.preventDefault(); dz.classList.remove('drag'); }));
        dz.addEventListener('drop', (e) => { [...e.dataTransfer.files].forEach((f) => dt.items.add(f)); render(); });

        const form = dz.closest('form');
        const prog = $('[data-upload-progress]');
        const maxBytes = parseInt(dz.dataset.maxUpload || '0', 10) || 8 * 1048576;
        // Teilstück-Größe: deutlich unter dem Server-Limit, max. 16 MB
        const chunkSize = Math.max(512 * 1024, Math.min(Math.floor(maxBytes * 0.7), 16 * 1048576));
        const mb = (b) => (b / 1048576).toFixed(1).replace('.', ',') + ' MB';
        const setProgress = (done, total, label) => {
            prog.hidden = false;
            const p = total ? Math.round((done / total) * 100) : 0;
            $('.bar span', prog).style.width = p + '%';
            $('[data-upload-text]', prog).textContent = `${label} ${p}% (${mb(done)} / ${mb(total)})`;
        };
        const showError = (msg) => {
            prog.hidden = false;
            $('.bar span', prog).style.width = '0';
            $('[data-upload-text]', prog).innerHTML = '<span class="bad">✗ ' + msg.replace(/</g, '&lt;') + '</span>';
        };
        const randomId = () => [...crypto.getRandomValues(new Uint8Array(16))].map((x) => x.toString(16).padStart(2, '0')).join('');
        const send = (target, fd, onUp) => new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', target);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            if (onUp) xhr.upload.onprogress = (ev) => ev.lengthComputable && onUp(ev.loaded);
            xhr.onload = () => (xhr.status >= 400
                ? reject(new Error(`Fehler ${xhr.status}: ` + (xhr.responseText.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300) || 'Anfrage fehlgeschlagen')))
                : resolve(xhr));
            xhr.onerror = () => reject(new Error('Verbindung abgebrochen.'));
            xhr.send(fd);
        });
        // Eine Datei in Teilstücken hochladen → upload_id
        const uploadChunked = async (file, onProgress) => {
            const id = randomId();
            const total = Math.max(1, Math.ceil(file.size / chunkSize));
            for (let i = 0; i < total; i++) {
                const fd = new FormData();
                fd.append('_csrf', APP.csrf);
                fd.append('upload_id', id);
                fd.append('index', i);
                fd.append('total', total);
                fd.append('name', file.name);
                fd.append('chunk', file.slice(i * chunkSize, (i + 1) * chunkSize), 'chunk');
                let tries = 0;
                for (;;) {
                    try {
                        await send(url('admin/upload-chunk'), fd, (loaded) => onProgress(i * chunkSize + loaded));
                        break;
                    } catch (err) {
                        if (++tries >= 3 || /^Fehler 4/.test(err.message)) throw err;
                        await new Promise((r) => setTimeout(r, 1500 * tries)); // kurzer Netzaussetzer → nochmal
                    }
                }
            }
            return id;
        };

        let busy = false;
        form.addEventListener('submit', async (e) => {
            if (e.submitter && e.submitter.getAttribute('form')) return; // Buttons anderer Formulare
            const big = [...input.files];
            const others = [...form.querySelectorAll('input[type=file]')].filter((i) => i !== input).flatMap((i) => [...i.files]);
            if (!big.length && !others.length) return; // normales Absenden
            e.preventDefault();
            if (busy) return;
            const otherSize = others.reduce((s, f) => s + f.size, 0);
            if (otherSize > maxBytes * 0.95) {
                showError(`Bilder zusammen ${mb(otherSize)} – max. ${mb(maxBytes)} pro Speichern. Bitte weniger Bilder auf einmal.`);
                return;
            }
            busy = true;
            $$('button', form).forEach((b) => (b.disabled = true));
            try {
                // 1. Download-Dateien stückweise hochladen
                const totalBig = big.reduce((s, f) => s + f.size, 0);
                let doneBefore = 0;
                const ids = [];
                for (const f of big) {
                    ids.push(await uploadChunked(f, (n) => setProgress(doneBefore + Math.min(n, f.size), totalBig, `Lade „${f.name}“ hoch…`)));
                    doneBefore += f.size;
                }
                // 2. Formular (ohne große Dateien) speichern
                const fd = new FormData(form);
                fd.delete('files[]');
                ids.forEach((id) => fd.append('chunked[]', id));
                $('[data-upload-text]', prog).textContent = 'Speichere…';
                const xhr = await send(form.action || location.href, fd, others.length ? (n) => setProgress(n, otherSize, 'Lade Bilder hoch…') : null);
                location.href = xhr.responseURL || location.href;
            } catch (err) {
                showError(err.message);
                busy = false;
                $$('button', form).forEach((b) => (b.disabled = false));
            }
        });
    }

    // ── System-Update (Admin) ────────────────────────────
    const upd = $('[data-updater]');
    if (upd) {
        const status = $('[data-upd-status]', upd);
        const changes = $('[data-upd-changes]', upd);
        const run = $('[data-upd-run]', upd);
        const log = $('[data-upd-log]', upd);
        const post = async (action) => {
            const fd = new FormData();
            fd.append('_csrf', APP.csrf);
            fd.append('do', action);
            const r = await fetch(url('admin/update'), { method: 'POST', body: fd });
            const text = await r.text();
            try { return JSON.parse(text); } catch { return { success: false, error: 'Ungültige Antwort: ' + text.slice(0, 300) }; }
        };
        $$('[data-upd]', upd).forEach((b) => b.addEventListener('click', async () => {
            const action = b.dataset.upd;
            if (action === 'update' && !confirm('Update jetzt einspielen?')) return;
            $$('[data-upd]', upd).forEach((x) => (x.disabled = true));
            const orig = b.innerHTML;
            b.innerHTML = '<span class="spinner"></span> Bitte warten…';
            try {
                const res = await post(action);
                if (action === 'check') {
                    if (!res.success) { status.innerHTML = `<span class="bad">✗ ${res.error}</span>`; return; }
                    $('[data-upd-remote]').textContent = res.remote ? 'v' + res.remote : '?';
                    if (res.upToDate) {
                        status.innerHTML = '<span class="ok">✓ Du verwendest die aktuelle Version.</span>';
                        changes.hidden = true; run.hidden = true;
                    } else {
                        status.innerHTML = `<b>Neue Version v${res.remote} verfügbar!</b>`;
                        changes.innerHTML = res.changes || '<p class="muted">Keine Changelog-Einträge.</p>';
                        changes.hidden = false; run.hidden = false;
                    }
                } else {
                    log.hidden = false;
                    log.textContent = (res.log || []).join('\n') + (res.error ? '\n✗ ' + res.error : '');
                    if (action === 'update' && res.success) {
                        log.textContent += '\n\nSeite wird in 3 Sekunden neu geladen…';
                        setTimeout(() => location.reload(), 3000);
                    }
                }
            } finally {
                b.innerHTML = orig;
                $$('[data-upd]', upd).forEach((x) => (x.disabled = false));
            }
        }));
    }

    // ── Warenkorb: Mengen per +/- ändern, automatisch speichern ──
    const cartForm = $('[data-cart]');
    if (cartForm) {
        let timer;
        const save = () => { clearTimeout(timer); timer = setTimeout(() => { cartForm.classList.add('is-saving'); cartForm.submit(); }, 600); };
        $$('[data-stepper]', cartForm).forEach((st) => {
            const input = $('input', st);
            const clamp = (n) => Math.max(1, Math.min(parseInt(input.max, 10) || 99, n));
            $$('[data-step]', st).forEach((b) => b.addEventListener('click', () => {
                const n = clamp((parseInt(input.value, 10) || 1) + parseInt(b.dataset.step, 10));
                if (String(n) !== input.value) { input.value = n; save(); }
            }));
            input.addEventListener('change', () => { input.value = clamp(parseInt(input.value, 10) || 1); save(); });
        });
    }

    // ── Produktseite: Varianten-Auswahl ──────────────────
    $$('[data-buybox]').forEach((box) => {
        const form = $('.buyform', box);
        if (!form) return;
        const priceEl = $('[data-buybox-price]', box);
        const qty = $('[data-qty]', box);
        const buyBtn = $('[data-buy-btn]', box);
        const freeBtn = $('[data-free-btn]', box);
        const shipNote = $('[data-ship-note]', box);
        const groups = $$('[data-kind-group]', box);
        const tabs = $$('[data-kind-tab]', box);
        const defaultPrice = priceEl.textContent;

        const update = () => {
            const r = $('input[name=variant_id]:checked', form);
            priceEl.textContent = r ? r.dataset.price : defaultPrice;
            priceEl.classList.toggle('price-free', !!r && r.dataset.price === 'Gratis');
            const physical = r && r.dataset.kind === 'physical';
            const free = r && r.dataset.free === '1';
            qty.hidden = !physical;
            buyBtn.hidden = free;
            freeBtn.hidden = !free;
            if (shipNote) shipNote.hidden = !!r && !physical;
            buyBtn.disabled = !r;
        };
        const showKind = (kind) => {
            tabs.forEach((t) => t.classList.toggle('active', t.dataset.kindTab === kind));
            groups.forEach((g) => (g.hidden = tabs.length > 0 && g.dataset.kindGroup !== kind));
            const cur = $('input[name=variant_id]:checked', form);
            if (!cur || cur.dataset.kind !== kind) {
                const first = $(`[data-kind-group="${kind}"] input[name=variant_id]:not(:disabled)`, form);
                if (cur) cur.checked = false;
                if (first) first.checked = true;
            }
            update();
        };
        tabs.forEach((t) => t.addEventListener('click', () => showKind(t.dataset.kindTab)));
        form.addEventListener('change', update);
        form.addEventListener('submit', (e) => { if (!$('input[name=variant_id]:checked', form)) { e.preventDefault(); alert('Bitte eine Variante wählen.'); } });
        showKind(tabs[0]?.dataset.kindTab || groups[0]?.dataset.kindGroup);
    });

    // ── Kasse: Versandkosten & Abholung ──────────────────
    const co = $('[data-checkout]');
    if (co) {
        const totalEl = $('[data-total-display]', co);
        const shipEl = $('[data-ship-display]', co);
        const items = parseInt(totalEl.dataset.items, 10);
        const fmt = (c) => (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' €';
        const update = () => {
            const m = $('input[name=method]:checked', co);
            if (!shipEl) return;
            const ship = m ? parseInt(m.dataset.shipCents, 10) : 0;
            shipEl.textContent = m ? (ship ? fmt(ship) : 'kostenlos') : '–';
            totalEl.textContent = fmt(items + ship);
            const pickup = m && m.dataset.pickup === '1';
            $$('[data-addr]', co).forEach((f) => {
                f.classList.toggle('off', pickup);
                $('input', f).required = !pickup;
            });
        };
        co.addEventListener('change', update);
        update();
    }

    // ── Admin: Varianten-Editor ──────────────────────────
    const vlist = $('[data-variant-list]');
    if (vlist) {
        const tpl = $('[data-variant-template]');
        let n = 1;
        const syncRow = (row) => {
            const kind = $('[data-variant-kind]', row).value;
            $('[data-files-field]', row).hidden = kind !== 'download';
            $('[data-stock-field]', row).style.visibility = kind === 'physical' ? '' : 'hidden';
        };
        const addRow = (values = {}) => {
            n++;
            const html = tpl.innerHTML.replaceAll('__KEY__', 'n' + n);
            const wrap = document.createElement('div');
            wrap.innerHTML = html.trim();
            const row = wrap.firstElementChild;
            if (values.label) $('input[name$="[label]"]', row).value = values.label;
            if (values.kind) $('[data-variant-kind]', row).value = values.kind;
            if (values.price) $('input[name$="[price]"]', row).value = values.price;
            $('input[name$="[sort]"]', row).value = values.sort ?? n;
            vlist.appendChild(row);
            syncRow(row);
            return row;
        };
        const emptyRows = () => $$('[data-variant-row]', vlist).filter((r) => !r.querySelector('input[name$="[label]"]').value.trim() && !r.querySelector('input[name$="[delete]"]'));
        $$('[data-variant-row]', vlist).forEach(syncRow);
        vlist.addEventListener('change', (e) => { if (e.target.matches('[data-variant-kind]')) syncRow(e.target.closest('[data-variant-row]')); });
        $('[data-variant-add]')?.addEventListener('click', () => $('input', addRow()).focus());
        $$('[data-variant-preset]').forEach((b) => b.addEventListener('click', () => {
            emptyRows().forEach((r) => r.remove());
            const presets = {
                'dl-print': [
                    { label: 'STL/3MF-Dateien', kind: 'download', price: '0,00' },
                    { label: 'Fertig gedruckt', kind: 'physical', price: '' },
                ],
                sizes: ['S', 'M', 'L'].flatMap((s, i) => [
                    { label: `Größe ${s} – Dateien`, kind: 'download', price: '', sort: i * 2 + 1 },
                    { label: `Größe ${s} – gedruckt`, kind: 'physical', price: '', sort: i * 2 + 2 },
                ]),
            };
            presets[b.dataset.variantPreset].forEach((v) => addRow(v));
            alert('Vorlage eingefügt – bitte Preise eintragen und speichern.');
        }));
    }
})();
