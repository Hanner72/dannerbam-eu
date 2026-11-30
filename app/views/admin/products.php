<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <div class="head-row"><h1>Produkte</h1><a class="btn btn-accent" href="<?= e(url('admin/product/new')) ?>">+ Neues Produkt</a></div>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th></th><th>Titel</th><th>Typ</th><th>Preis</th><th>Dateien</th><th>Downloads</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td class="td-thumb"><?php if ($p['cover_image']): ?><img src="<?= e(media_url($p['cover_image'])) ?>" alt=""><?php endif; ?></td>
                    <td><a href="<?= e(url('admin/product/' . $p['id'])) ?>"><strong><?= e($p['title']) ?></strong></a><div class="muted small"><?= e($p['slug']) ?></div></td>
                    <td><?= e(product_types()[$p['type']] ?? $p['type']) ?></td>
                    <td><?= e(money((int)$p['price_cents'])) ?></td>
                    <td><?= (int)$p['file_count'] ?></td>
                    <td><?= (int)$p['downloads_count'] ?></td>
                    <td><?= $p['published'] ? '<span class="badge badge-ok">Online</span>' : '<span class="badge badge-warn">Entwurf</span>' ?><?= $p['featured'] ? ' <span class="badge badge-accent">★</span>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="7" class="muted center">Noch keine Produkte.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div></section>
