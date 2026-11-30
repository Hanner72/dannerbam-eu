<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1><?= $page ? e($page['title']) : 'Neue Seite' ?></h1>
    <form method="post" class="form card pad-l">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="field"><span>Titel</span><input name="title" value="<?= e($page['title'] ?? '') ?>" required></label>
            <?php if (!$page): ?><label class="field"><span>URL-Kürzel</span><input name="slug" placeholder="automatisch aus Titel"></label><?php else: ?><input type="hidden" name="slug" value=""><?php endif; ?>
        </div>
        <div class="field"><span>Inhalt</span><?php partial('partials/editor', ['name' => 'body', 'value' => $page['body'] ?? '', 'rows' => 20]); ?></div>
        <div class="form-actions">
            <button class="btn btn-accent">Speichern</button>
            <?php if ($page): ?><a class="btn btn-ghost" href="<?= e(url('page/' . $page['slug'])) ?>" target="_blank">Ansehen</a><?php endif; ?>
            <?php if ($page && !in_array($page['slug'], ['impressum', 'datenschutz'], true)): ?>
                <button class="btn btn-ghost btn-danger-text push-right" name="do" value="delete" formnovalidate data-confirm-btn="Seite löschen?">Löschen</button>
            <?php endif; ?>
        </div>
    </form>
</div>
</div></section>
