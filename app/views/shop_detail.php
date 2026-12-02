<?php
/** @var array $p @var array $files @var array $images @var array $viewerFiles @var array $variants @var array $access */
$types = product_types();
$gallery = array_merge($p['cover_image'] ? [$p['cover_image']] : [], array_column($images, 'stored_name'));
$u = user();
?>
<section class="section section-tight">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= e(url('shop')) ?>">Shop</a> / <a href="<?= e(url('shop', ['type' => $p['type']])) ?>"><?= e($types[$p['type']] ?? '') ?></a></nav>

        <div class="product-layout">
            <div class="product-media" data-media>
                <?php
                // Standardansicht: '' = automatisch (3D), 'image' = Bild, 'all' = alle Teile, Zahl = bestimmte Datei
                $dv = (string)($p['default_view'] ?? '');
                $show3d = $viewerFiles && !($dv === 'image' && $gallery);
                $isDerived = fn($f) => str_ends_with(strtolower($f['original_name']), '.scad.glb');
                $parts = array_values(array_filter($viewerFiles, fn($f) => !$isDerived($f)));
                $multi = count($parts) > 1;
                $initial = null;
                if ($viewerFiles) {
                    if ($dv === 'all' && $multi) $initial = 'all';
                    elseif ($dv === '' && ($d = array_values(array_filter($viewerFiles, $isDerived)))) $initial = (string)$d[0]['id'];
                    elseif (ctype_digit($dv)) foreach ($viewerFiles as $vf) if ((int)$vf['id'] === (int)$dv) $initial = (string)$vf['id'];
                    $initial ??= (string)$viewerFiles[0]['id'];
                }
                ?>
                <?php if ($viewerFiles && $gallery): ?>
                    <div class="segmented media-tabs" role="tablist">
                        <button type="button" data-media-tab="3d" class="<?= $show3d ? 'active' : '' ?>"><?= icon('cube') ?> 3D-Ansicht</button>
                        <button type="button" data-media-tab="images" class="<?= $show3d ? '' : 'active' ?>"><?= icon('eye') ?> Bilder</button>
                    </div>
                <?php endif; ?>

                <?php if (is_admin() && ($viewerFiles || $gallery)): ?>
                    <div class="flash flash-info small admin-view-note">
                        <b>Admin-Ansicht:</b> Du siehst alle 3D-Dateien. Besucher sehen im Viewer
                        <?= $publicViewer ? 'nur: ' . e(implode(', ', array_map(fn($f) => $f['label'] ?: $f['original_name'], $publicViewer))) : '<b>keine 3D-Ansicht</b> (keine Datei als Vorschau markiert) – nur die Bilder' ?>.
                    </div>
                <?php endif; ?>
                <?php if ($viewerFiles): ?>
                    <div data-media-pane="3d" <?= $show3d ? '' : 'hidden' ?>>
                    <div class="viewer3d" data-viewer>
                        <div class="viewer-canvas" data-viewer-canvas></div>
                        <div class="viewer-loading" data-viewer-loading><span class="spinner"></span> Modell wird geladen…</div>
                        <div class="viewer-info" data-viewer-info></div>
                        <div class="viewer-tools">
                            <?php if (count($viewerFiles) > 1): ?>
                                <select data-viewer-select aria-label="Modell wählen">
                                    <?php if ($multi): ?><option value="all" <?= $initial === 'all' ? 'selected' : '' ?>>Alle Teile (<?= count($parts) ?>)</option><?php endif; ?>
                                    <?php foreach ($viewerFiles as $vf): ?>
                                        <option value="<?= (int)$vf['id'] ?>" <?= $initial === (string)$vf['id'] ? 'selected' : '' ?>><?= e($vf['label'] ?: $vf['original_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <button type="button" data-viewer-action="rotate" title="Auto-Rotation" class="on"><?= icon('refresh') ?></button>
                            <button type="button" data-viewer-action="wire" title="Drahtgitter"><?= icon('cube') ?></button>
                            <input type="color" data-viewer-color value="#ff6700" title="Farbe">
                            <button type="button" data-viewer-action="reset" title="Ansicht zurücksetzen"><?= icon('eye') ?></button>
                            <button type="button" data-viewer-action="full" title="Vollbild"><?= icon('expand') ?></button>
                        </div>
                        <script type="application/json" data-viewer-initial><?= json_encode([
                            'initial' => $initial,
                            'files' => array_map(fn($vf) => ['id' => (string)$vf['id'], 'url' => url('preview/' . $vf['id']), 'ext' => file_ext($vf['original_name']), 'name' => $vf['label'] ?: $vf['original_name'], 'derived' => $isDerived($vf)], $viewerFiles),
                        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
                    </div>
                    <p class="muted small center">Ziehen zum Drehen · Scrollen zum Zoomen · Rechtsklick zum Verschieben</p>
                    </div>
                <?php endif; ?>

                <?php if ($gallery): ?>
                    <div class="gallery" data-gallery data-media-pane="images" <?= $show3d ? 'hidden' : '' ?>>
                        <div class="gallery-main"><img src="<?= e(media_url($gallery[0])) ?>" alt="<?= e($p['title']) ?>" data-gallery-main></div>
                        <?php if (count($gallery) > 1): ?>
                            <div class="gallery-strip">
                                <?php foreach ($gallery as $img): ?>
                                    <a href="<?= e(media_url($img)) ?>" data-gallery-item><img src="<?= e(media_url($img)) ?>" alt="" loading="lazy"></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif (!$viewerFiles): ?>
                    <div class="product-thumb-ph product-thumb-big"><?= icon($p['type'] === 'software' ? 'code' : 'cube', 'ico-xxl') ?></div>
                <?php endif; ?>
            </div>

            <aside class="product-side">
                <span class="badge badge-type type-<?= e($p['type']) ?>"><?= e($types[$p['type']] ?? '') ?></span>
                <?php if (!$p['published']): ?><span class="badge badge-warn">Entwurf</span><?php endif; ?>
                <h1 class="product-title"><?= e($p['title']) ?></h1>
                <?php if ($p['summary']): ?><p class="lead"><?= e($p['summary']) ?></p><?php endif; ?>

                <?php partial('partials/buybox', compact('p', 'variants', 'variantFiles', 'files', 'access', 'pendingOrder')); ?>

                <dl class="meta-list">
                    <?php if ($p['version']): ?><dt>Version</dt><dd><?= e($p['version']) ?></dd><?php endif; ?>
                    <?php if ($p['license']): ?><dt>Lizenz</dt><dd><?= e($p['license']) ?></dd><?php endif; ?>
                    <dt>Downloads</dt><dd><?= (int)$p['downloads_count'] ?></dd>
                    <dt>Aktualisiert</dt><dd><?= e(fmt_date($p['updated_at'], false)) ?></dd>
                </dl>
                <?php if ($p['tags']): ?>
                    <div class="tags"><?php foreach (array_filter(array_map('trim', explode(',', $p['tags']))) as $tag): ?><a class="tag" href="<?= e(url('shop', ['q' => $tag])) ?>">#<?= e($tag) ?></a><?php endforeach; ?></div>
                <?php endif; ?>
                <?php if (is_admin()): ?><a class="btn btn-sm btn-ghost mt" href="<?= e(url('admin/product/' . $p['id'])) ?>"><?= icon('edit') ?> Bearbeiten</a><?php endif; ?>
            </aside>
        </div>

        <div class="product-content">
            <?php if ($p['description']): ?>
                <article class="prose card pad-l"><?= md($p['description']) ?></article>
            <?php endif; ?>
            <?php if ($p['youtube_id']): ?>
                <div class="card pad">
                    <h2 class="h3">Video zum Projekt</h2>
                    <?php partial('partials/yt_embed', ['v' => ['id' => $p['youtube_id'], 'title' => $p['title']], 'big' => true]); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php $needsViewer = (bool)$viewerFiles; ?>
