/* 3D-Viewer für STL / OBJ / 3MF / GLB / GLTF – three.js (selbst gehostet, keine CDN-Requests) */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { STLLoader } from 'three/addons/loaders/STLLoader.js';
import { OBJLoader } from 'three/addons/loaders/OBJLoader.js';
import { ThreeMFLoader } from 'three/addons/loaders/3MFLoader.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

class ModelViewer {
    constructor(root) {
        this.root = root;
        this.canvasHost = root.querySelector('[data-viewer-canvas]');
        this.loadingEl = root.querySelector('[data-viewer-loading]');
        this.infoEl = root.querySelector('[data-viewer-info]');
        this.color = new THREE.Color(root.querySelector('[data-viewer-color]')?.value || '#ff6700');
        this.autoRotate = true;
        this.wireframe = false;
        this.visible = true;

        const r = (this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true }));
        r.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        r.outputColorSpace = THREE.SRGBColorSpace;
        r.toneMapping = THREE.ACESFilmicToneMapping;
        r.shadowMap.enabled = true;
        r.shadowMap.type = THREE.PCFSoftShadowMap;
        this.canvasHost.appendChild(r.domElement);

        this.scene = new THREE.Scene();
        const pmrem = new THREE.PMREMGenerator(r);
        this.scene.environment = pmrem.fromScene(new RoomEnvironment(r), 0.04).texture;

        this.camera = new THREE.PerspectiveCamera(40, 1, 0.1, 100000);
        this.controls = new OrbitControls(this.camera, r.domElement);
        this.controls.enableDamping = true;
        this.controls.autoRotate = true;
        this.controls.autoRotateSpeed = 1.2;
        this.controls.addEventListener('start', () => { this.controls.autoRotate = false; });

        const hemi = new THREE.HemisphereLight(0xffffff, 0x223344, 0.6);
        this.scene.add(hemi);
        this.sun = new THREE.DirectionalLight(0xffffff, 1.6);
        this.sun.castShadow = true;
        this.sun.shadow.mapSize.set(2048, 2048);
        this.scene.add(this.sun);
        this.scene.add(this.sun.target);

        this.bindUi();
        new ResizeObserver(() => this.resize()).observe(root);
        new IntersectionObserver((e) => { this.visible = e[0].isIntersecting; }).observe(root);
        this.resize();
        this.loop();
    }

    bindUi() {
        const q = (s) => this.root.querySelector(s);
        q('[data-viewer-select]')?.addEventListener('change', (e) => {
            const o = e.target.selectedOptions[0];
            this.load(o.value, o.dataset.ext);
        });
        q('[data-viewer-color]')?.addEventListener('input', (e) => {
            this.color.set(e.target.value);
            this.applyMaterial(true);
        });
        this.root.querySelectorAll('[data-viewer-action]').forEach((b) => b.addEventListener('click', () => {
            const a = b.dataset.viewerAction;
            if (a === 'rotate') { this.autoRotate = !this.autoRotate; this.controls.autoRotate = this.autoRotate; b.classList.toggle('on', this.autoRotate); }
            if (a === 'wire') { this.wireframe = !this.wireframe; b.classList.toggle('on', this.wireframe); this.applyMaterial(false); }
            if (a === 'reset') { this.fit(); this.controls.autoRotate = this.autoRotate; }
            if (a === 'full') {
                if (document.fullscreenElement) document.exitFullscreen();
                else this.root.requestFullscreen?.();
            }
        }));
    }

    resize() {
        const w = this.canvasHost.clientWidth, h = this.canvasHost.clientHeight;
        if (!w || !h) return;
        this.renderer.setSize(w, h, false);
        this.camera.aspect = w / h;
        this.camera.updateProjectionMatrix();
    }

    loop() {
        requestAnimationFrame(() => this.loop());
        if (!this.visible) return;
        this.controls.update();
        this.renderer.render(this.scene, this.camera);
    }

    setLoading(msg) {
        this.loadingEl.hidden = !msg;
        if (msg) this.loadingEl.innerHTML = msg;
    }

    async load(url, ext) {
        this.setLoading('<span><span class="spinner"></span> Modell wird geladen…</span>');
        try {
            const obj = await this.parse(url, ext.toLowerCase());
            this.setModel(obj, ext.toLowerCase());
            this.setLoading(null);
        } catch (err) {
            console.error(err);
            this.setLoading('<span>⚠️ Modell konnte nicht geladen werden.</span>');
        }
    }

    parse(url, ext) {
        const onProgress = (e) => {
            if (e.lengthComputable) this.setLoading(`<span><span class="spinner"></span> Lade Modell… ${Math.round((e.loaded / e.total) * 100)}%</span>`);
        };
        return new Promise((resolve, reject) => {
            if (ext === 'stl') {
                new STLLoader().load(url, (geo) => {
                    geo.computeVertexNormals();
                    resolve(new THREE.Mesh(geo, this.makeMaterial()));
                }, onProgress, reject);
            } else if (ext === 'obj') {
                new OBJLoader().load(url, resolve, onProgress, reject);
            } else if (ext === '3mf') {
                new ThreeMFLoader().load(url, resolve, onProgress, reject);
            } else if (ext === 'glb' || ext === 'gltf') {
                new GLTFLoader().load(url, (g) => resolve(g.scene), onProgress, reject);
            } else {
                reject(new Error('Format nicht unterstützt: ' + ext));
            }
        });
    }

    makeMaterial() {
        return new THREE.MeshStandardMaterial({ color: this.color, roughness: 0.55, metalness: 0.05, wireframe: this.wireframe });
    }

    /** force=true: Farbe auf alle Meshes anwenden (auch 3MF/GLB mit eigenen Materialien) */
    applyMaterial(force) {
        if (!this.model) return;
        this.model.traverse((m) => {
            if (!m.isMesh) return;
            const mats = Array.isArray(m.material) ? m.material : [m.material];
            mats.forEach((mat) => {
                mat.wireframe = this.wireframe;
                if ((force || this.ownColor) && mat.color) mat.color.copy(this.color);
            });
        });
    }

    setModel(obj, ext) {
        if (this.model) {
            this.scene.remove(this.model);
            this.model.traverse((m) => { if (m.isMesh) { m.geometry.dispose(); } });
        }
        if (this.helpers) this.helpers.forEach((h) => this.scene.remove(h));

        // CAD-/Slicer-Formate sind Z-oben → in three.js (Y-oben) drehen
        const wrapper = new THREE.Group();
        if (ext === 'stl' || ext === '3mf') obj.rotation.x = -Math.PI / 2;
        wrapper.add(obj);

        // OBJ ohne Material → eigenes Material
        this.ownColor = ext === 'stl' || ext === 'obj';
        let tris = 0;
        wrapper.traverse((m) => {
            if (!m.isMesh) return;
            if (ext === 'obj') m.material = this.makeMaterial();
            m.castShadow = true;
            m.receiveShadow = true;
            const g = m.geometry;
            tris += g.index ? g.index.count / 3 : g.attributes.position.count / 3;
        });

        // Auf die "Druckplatte" stellen und zentrieren
        wrapper.updateMatrixWorld(true);
        const box = new THREE.Box3().setFromObject(wrapper);
        const size = box.getSize(new THREE.Vector3());
        const center = box.getCenter(new THREE.Vector3());
        wrapper.position.set(-center.x, -box.min.y, -center.z);
        this.scene.add(wrapper);
        this.model = wrapper;
        this.size = size;
        this.applyMaterial(false);

        // Raster in 10-mm-Schritten (STL/3MF-Einheiten = mm)
        const maxDim = Math.max(size.x, size.z, size.y);
        const gridSize = Math.ceil((Math.max(size.x, size.z) * 1.6) / 10) * 10 || 100;
        const grid = new THREE.GridHelper(gridSize, Math.max(4, Math.round(gridSize / 10)), 0x3a4252, 0x252b37);
        grid.material.transparent = true;
        grid.material.opacity = 0.7;
        const shadowPlane = new THREE.Mesh(new THREE.PlaneGeometry(gridSize * 3, gridSize * 3), new THREE.ShadowMaterial({ opacity: 0.35 }));
        shadowPlane.rotation.x = -Math.PI / 2;
        shadowPlane.position.y = -0.01;
        shadowPlane.receiveShadow = true;
        this.helpers = [grid, shadowPlane];
        this.helpers.forEach((h) => this.scene.add(h));

        // Licht passend zur Modellgröße
        this.sun.position.set(maxDim * 1.2, maxDim * 2, maxDim * 1.0);
        const sc = this.sun.shadow.camera;
        sc.left = sc.bottom = -maxDim * 1.5;
        sc.right = sc.top = maxDim * 1.5;
        sc.near = 0.1; sc.far = maxDim * 6;
        sc.updateProjectionMatrix();

        const fmt = (n) => (n >= 100 ? n.toFixed(0) : n.toFixed(1)).replace('.', ',');
        const unitNote = ext === 'stl' || ext === '3mf' ? ' mm' : '';
        this.infoEl.textContent = `${fmt(size.x)} × ${fmt(size.z)} × ${fmt(size.y)}${unitNote} · ${Math.round(tris).toLocaleString('de-AT')} Dreiecke`;
        this.fit();
    }

    fit() {
        if (!this.size) return;
        const s = this.size;
        const radius = Math.max(s.length() / 2, 1);
        const dist = radius / Math.sin(THREE.MathUtils.degToRad(this.camera.fov / 2)) * 1.05;
        const target = new THREE.Vector3(0, s.y / 2, 0);
        this.camera.position.copy(target).add(new THREE.Vector3(1, 0.75, 1.15).normalize().multiplyScalar(dist));
        this.camera.near = dist / 100;
        this.camera.far = dist * 100;
        this.camera.updateProjectionMatrix();
        this.controls.target.copy(target);
        this.controls.minDistance = radius * 0.3;
        this.controls.maxDistance = dist * 5;
        this.controls.update();
    }
}

document.querySelectorAll('[data-viewer]').forEach((root) => {
    const init = JSON.parse(root.querySelector('[data-viewer-initial]').textContent);
    const v = new ModelViewer(root);
    v.load(init.url, init.ext);
});
