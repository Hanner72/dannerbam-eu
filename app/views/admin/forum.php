<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1>Forum-Kategorien</h1>
    <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="do" value="save">
        <div class="table-wrap card">
            <table class="table">
                <thead><tr><th>Reihenf.</th><th>Titel</th><th>Beschreibung</th><th>Themen</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($cats as $c): ?>
                    <tr>
                        <td><input type="number" class="input-xs" name="cat[<?= (int)$c['id'] ?>][sort]" value="<?= (int)$c['sort'] ?>"></td>
                        <td><input name="cat[<?= (int)$c['id'] ?>][title]" value="<?= e($c['title']) ?>"></td>
                        <td><input name="cat[<?= (int)$c['id'] ?>][description]" value="<?= e($c['description']) ?>"></td>
                        <td><?= (int)$c['threads'] ?></td>
                        <td><button class="btn btn-xs btn-ghost btn-danger-text" form="del-<?= (int)$c['id'] ?>" data-confirm-btn="Kategorie löschen?"><?= icon('trash') ?></button></td>
                    </tr>
                <?php endforeach; ?>
                <tr><td></td><td><input name="new_title" placeholder="+ Neue Kategorie"></td><td><input name="new_description" placeholder="Beschreibung"></td><td></td><td></td></tr>
                </tbody>
            </table>
        </div>
        <div class="form-actions"><button class="btn btn-accent">Speichern</button></div>
    </form>
    <?php foreach ($cats as $c): ?><form id="del-<?= (int)$c['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="cat_id" value="<?= (int)$c['id'] ?>"></form><?php endforeach; ?>
    <p class="muted small">In der Kategorie mit dem Kürzel <code>ankuendigungen</code> dürfen nur Admins Themen erstellen.</p>
</div>
</div></section>
