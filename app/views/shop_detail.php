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
            <div class="product-media">
                <?php if ($viewerFiles): ?>
                    <div class="viewer3d" data-viewer>
                        <div class="viewer-canvas" data-viewer-canvas></div>
                        <div class="viewer-loading" data-viewer-loading><span class="spinner"></span> Modell wird geladen…</div>
                        <div class="viewer-info" data-viewer-info></div>
                        <div class="viewer-tools">
                            <?php if (count($viewerFiles) > 1): ?>
                                <select data-viewer-select aria-label="Modell wählen">
                                    <?php foreach ($viewerFiles as $vf): ?>
                                        <option value="<?= e(url('preview/' . $vf['id'])) ?>" data-ext="<?= e(file_ext($vf['original_name'])) ?>"><?= e($vf['label'] ?: $vf['original_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <button type="button" data-viewer-action="rotate" title="Auto-Rotation" class="on"><?= icon('refresh') ?></button>
                            <button type="button" data-viewer-action="wire" title="Drahtgitter"><?= icon('cube') ?></button>
                            <input type="color" data-viewer-color value="#ff6700" title="Farbe">
                            <button type="button" data-viewer-action="reset" title="Ansicht zurücksetzen"><?= icon('eye') ?></button>
                            <button type="button" data-viewer-action="full" title="Vollbild"><?= icon('expand') ?></button>
                        </div>
                        <script type="application/json" data-viewer-initial><?= json_encode(['url' => url('preview/' . $viewerFiles[0]['id']), 'ext' => file_ext($viewerFiles[0]['original_name'])]) ?></script>
                    </div>
                    <p class="muted small center">Ziehen zum Drehen · Scrollen zum Zoomen · Rechtsklick zum Verschieben</p>
                <?php endif; ?>

                <?php if ($gallery): ?>
                    <div class="gallery <?= $viewerFiles ? 'gallery-thumbs' : '' ?>" data-gallery>
                        <?php if (!$viewerFiles): ?>
                            <div class="gallery-main"><img src="<?= e(media_url($gallery[0])) ?>" alt="<?= e($p['title']) ?>" data-gallery-main></div>
                        <?php endif; ?>
                        <?php if (count($gallery) > 1 || $viewerFiles): ?>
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
