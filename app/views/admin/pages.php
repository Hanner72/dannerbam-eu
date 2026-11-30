<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <div class="head-row"><h1>Seiten</h1><a class="btn btn-accent" href="<?= e(url('admin/pages/new')) ?>">+ Neue Seite</a></div>
    <div class="list-card">
        <?php foreach ($pages as $pg): ?>
            <a class="list-row" href="<?= e(url('admin/pages/' . $pg['slug'])) ?>"><span class="list-main"><strong><?= e($pg['title']) ?></strong><span class="muted small"><?= e(url('page/' . $pg['slug'])) ?> · geändert <?= e(fmt_date($pg['updated_at'])) ?></span></span><?= icon('edit') ?></a>
        <?php endforeach; ?>
    </div>
</div>
</div></section>
