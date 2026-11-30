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
        const maxBytes = parseInt(dz.dataset.maxUpload || '0', 10);
        const mb = (b) => (b / 1048576).toFixed(1).replace('.', ',') + ' MB';
        const showError = (msg) => {
            prog.hidden = false;
            $('.bar span', prog).style.width = '0';
            $('[data-upload-text]', prog).innerHTML = '<span class="bad">✗ ' + msg + '</span>';
        };
        form.addEventListener('submit', (e) => {
            if (e.submitter && e.submitter.getAttribute('form')) return; // Buttons anderer Formulare
            const files = [...form.querySelectorAll('input[type=file]')].flatMap((i) => [...i.files]);
            if (!files.length) return;
            e.preventDefault();
            const total = files.reduce((s, f) => s + f.size, 0);
            if (maxBytes && total > maxBytes) {
                showError(`Zusammen ${mb(total)} – der Server erlaubt max. ${mb(maxBytes)} pro Speichern. Bitte weniger/kleinere Dateien auf einmal hochladen.`);
                return;
            }
            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action || location.href);
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            prog.hidden = false;
            xhr.upload.onprogress = (ev) => {
                if (!ev.lengthComputable) return;
                const p = Math.round((ev.loaded / ev.total) * 100);
                $('.bar span', prog).style.width = p + '%';
                $('[data-upload-text]', prog).textContent = `Hochladen… ${p}% (${mb(ev.loaded)} / ${mb(ev.total)})`;
            };
            xhr.onload = () => {
                if (xhr.status >= 400) {
                    const txt = xhr.responseText.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300);
                    showError(`Fehler ${xhr.status}: ${txt || 'Speichern fehlgeschlagen.'}`);
                    return;
                }
                location.href = xhr.responseURL || location.href;
            };
            xhr.onerror = () => showError('Verbindung abgebrochen – Upload fehlgeschlagen.');
            xhr.send(new FormData(form));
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
})();
