/* Admin: 3D-Vorschau aus einer .scad-Datei erzeugen.
 * OpenSCAD läuft als WebAssembly im Browser (nur hier im Admin), rendert die SCAD mit ihren
 * Standard-Parametern, das Ergebnis (OFF mit Farben) wird in ein kompaktes GLB umgewandelt
 * und als Vorschau-Datei zum Produkt hochgeladen. Besucher laden nur dieses GLB. */
import * as THREE from 'three';
import { GLTFExporter } from 'three/addons/exporters/GLTFExporter.js';

const BASE = window.APP.base;
const FONTS = ['DejaVuSans.ttf', 'DejaVuSans-Bold.ttf'];
const FONTS_CONF = '<?xml version="1.0"?><!DOCTYPE fontconfig SYSTEM "fonts.dtd"><fontconfig><dir>/fonts</dir></fontconfig>';
let modPromise = null;
let fontCache = null;

const loadOpenSCAD = () => (modPromise ??= import(BASE + '/assets/vendor/openscad/openscad.js'));
const loadFonts = async () => (fontCache ??= await Promise.all(FONTS.map(async (f) => {
    const r = await fetch(BASE + '/assets/vendor/openscad/fonts/' + f);
    if (!r.ok) throw new Error('Schrift fehlt: ' + f);
    return [f, new Uint8Array(await r.arrayBuffer())];
})));

/** SCAD-Quelltext → OFF-Text (+ Meldungen). Pro Aufruf eine frische Instanz (callMain geht nur einmal). */
async function renderScad(code) {
    const [{ createOpenSCAD }, fonts] = await Promise.all([loadOpenSCAD(), loadFonts()]);
    const log = [];
    const os = await createOpenSCAD({ print: (t) => log.push(t), printErr: (t) => log.push(t) });
    const inst = os.getInstance();
    inst.FS.mkdir('/fonts');
    fonts.forEach(([n, data]) => inst.FS.writeFile('/fonts/' + n, data));
    inst.FS.writeFile('/fonts/fonts.conf', FONTS_CONF);
    if (inst.ENV) inst.ENV.FONTCONFIG_FILE = '/fonts/fonts.conf';
    inst.FS.writeFile('/in.scad', code);
    let rc;
    try {
        rc = inst.callMain(['/in.scad', '-o', '/out.off', '--backend=manifold']);
    } catch (e) {
        rc = e;
    }
    let off = null;
    try { off = inst.FS.readFile('/out.off', { encoding: 'utf8' }); } catch { /* kein Ergebnis */ }
    const messages = log.filter((l) => /ERROR|WARNING/.test(l) && !/localization|Fontconfig/.test(l));
    if (!off) throw new Error((messages.join('\n') || 'OpenSCAD hat kein Modell erzeugt (Code ' + rc + ').'));
    return { off, messages };
}

/** OFF (optional mit Flächenfarben) → three.js-Gruppe, ein Mesh je Farbe, Z-oben → Y-oben */
function offToGroup(text) {
    // Zeilenweise (Kommentare/Leerzeilen raus) – Flächenfarben stehen optional am Zeilenende
    const lines = text.split('\n').map((l) => l.replace(/#.*/, '').trim()).filter(Boolean);
    let li = 0;
    const head = lines[li++].split(/\s+/);
    if (!/OFF$/.test(head[0])) throw new Error('Unerwartetes Format: ' + head[0]);
    const counts = head.length >= 3 ? head.slice(1) : lines[li++].split(/\s+/);
    const nv = +counts[0], nf = +counts[1];
    const pos = new Float32Array(nv * 3);
    for (let v = 0; v < nv; v++) {
        const [x, y, z] = lines[li++].split(/\s+/).map(Number);
        pos[v * 3] = x; pos[v * 3 + 1] = z; pos[v * 3 + 2] = -y; // Z-oben → Y-oben
    }
    const byColor = new Map();
    for (let f = 0; f < nf && li < lines.length; f++, li++) {
        const p = lines[li].split(/\s+/).map(Number);
        const n = p[0];
        const idx = p.slice(1, 1 + n);
        const col = p.slice(1 + n, 1 + n + 3);
        const key = col.length === 3 ? col.join(',') : '';
        if (!byColor.has(key)) byColor.set(key, []);
        const arr = byColor.get(key);
        for (let k = 1; k < n - 1; k++) arr.push(idx[0], idx[k], idx[k + 1]); // Fächer-Triangulierung
    }
    const group = new THREE.Group();
    for (const [key, tris] of byColor) {
        // Nur benutzte Punkte übernehmen (kompakt, indiziert, ohne Normalen → flach schattiert)
        const map = new Map();
        const vp = [];
        const index = new Uint32Array(tris.length);
        tris.forEach((v, k) => {
            let ni = map.get(v);
            if (ni === undefined) { ni = map.size; map.set(v, ni); vp.push(pos[v * 3], pos[v * 3 + 1], pos[v * 3 + 2]); }
            index[k] = ni;
        });
        const geo = new THREE.BufferGeometry();
        geo.setAttribute('position', new THREE.Float32BufferAttribute(vp, 3));
        geo.setIndex(new THREE.BufferAttribute(index, 1));
        const color = new THREE.Color('#ff6700');
        if (key) {
            let [r, g, b] = key.split(',').map(Number);
            if (r > 1 || g > 1 || b > 1) { r /= 255; g /= 255; b /= 255; }
            color.setRGB(r, g, b, THREE.SRGBColorSpace);
        }
        group.add(new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ color, roughness: 0.55, metalness: 0.05 })));
    }
    return group;
}

const toGlb = (obj) => new Promise((resolve, reject) => {
    new GLTFExporter().parse(obj, (res) => resolve(new Blob([res], { type: 'model/gltf-binary' })), reject, { binary: true });
});

async function uploadPreview(btn, blob, name) {
    const chunkSize = 2 * 1048576;
    const id = [...crypto.getRandomValues(new Uint8Array(16))].map((x) => x.toString(16).padStart(2, '0')).join('');
    const total = Math.max(1, Math.ceil(blob.size / chunkSize));
    const post = async (target, fd) => {
        fd.append('_csrf', window.APP.csrf);
        const r = await fetch(target, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const j = await r.json().catch(() => ({ ok: false, error: 'Fehler ' + r.status }));
        if (!r.ok || !j.ok) throw new Error(j.error || 'Upload fehlgeschlagen');
        return j;
    };
    for (let i = 0; i < total; i++) {
        const fd = new FormData();
        fd.append('upload_id', id); fd.append('index', i); fd.append('total', total); fd.append('name', name);
        fd.append('chunk', blob.slice(i * chunkSize, (i + 1) * chunkSize), 'chunk');
        await post(btn.dataset.chunkUrl, fd);
    }
    const fd = new FormData();
    fd.append('do', 'scad_preview'); fd.append('upload_id', id); fd.append('file_id', btn.dataset.fileId);
    return post(location.href, fd);
}

document.querySelectorAll('[data-scad-render]').forEach((btn) => {
    const status = document.querySelector(`[data-scad-status="${btn.dataset.fileId}"]`);
    const say = (html) => { status.hidden = false; status.innerHTML = html; };
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        const t0 = performance.now();
        try {
            say('<span class="spinner"></span> Lade OpenSCAD (einmalig ca. 14 MB)…');
            const [src] = await Promise.all([fetch(btn.dataset.src).then((r) => { if (!r.ok) throw new Error('SCAD-Datei nicht lesbar (' + r.status + ')'); return r.text(); }), loadOpenSCAD(), loadFonts()]);
            if (/^\s*(include|use)\s*</m.test(src)) say('<span class="spinner"></span> Rendere… (Hinweis: eingebundene Bibliotheken per include/use sind hier nicht verfügbar)');
            else say('<span class="spinner"></span> Rendere mit OpenSCAD…');
            await new Promise((r) => setTimeout(r, 30)); // Statusanzeige zeichnen lassen
            const { off, messages } = await renderScad(src);
            say('<span class="spinner"></span> Wandle um…');
            const group = offToGroup(off);
            const blob = await toGlb(group);
            say(`<span class="spinner"></span> Lade Vorschau hoch (${(blob.size / 1048576).toFixed(1).replace('.', ',')} MB)…`);
            await uploadPreview(btn, blob, btn.dataset.name.replace(/\.scad$/i, '') + '.scad.glb');
            const secs = ((performance.now() - t0) / 1000).toFixed(1).replace('.', ',');
            const warn = messages.length ? '<br><span class="muted">' + messages.slice(0, 5).map((m) => m.replace(/</g, '&lt;')).join('<br>') + '</span>' : '';
            say(`<span class="ok">✓ 3D-Vorschau erstellt (${secs} s)</span> – Seite wird neu geladen…${warn}`);
            setTimeout(() => location.reload(), messages.length ? 4000 : 1200);
        } catch (err) {
            console.error(err);
            say('<span class="bad">✗ ' + String(err.message || err).replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</span>');
            btn.disabled = false;
        }
    });
});
