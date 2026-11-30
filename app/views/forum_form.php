<section class="section">
    <div class="wrap wrap-mid">
        <nav class="crumbs"><a href="<?= e(url('forum')) ?>">Forum</a><?php if (!empty($cat)): ?> / <a href="<?= e(url('forum/c/' . $cat['slug'])) ?>"><?= e($cat['title']) ?></a><?php endif; ?></nav>
        <h1><?= e($title) ?></h1>
        <?php partial('partials/errors', ['errors' => $errors]); ?>
        <form class="card pad-l form" method="post">
            <?= csrf_field() ?>
            <?php if ($mode !== 'edit'): ?>
                <label class="field"><span>Titel</span><input type="text" name="title" value="<?= e($titleIn) ?>" maxlength="150" required autofocus></label>
            <?php endif; ?>
            <div class="field"><span>Beitrag</span><?php partial('partials/editor', ['name' => 'body', 'value' => $body, 'rows' => 12, 'required' => true]); ?></div>
            <div class="form-actions">
                <button class="btn btn-accent"><?= $mode === 'new' ? 'Thema erstellen' : 'Speichern' ?></button>
                <a class="btn btn-ghost" href="<?= e(!empty($post) ? url('forum/t/' . $post['tid']) : url('forum/c/' . $cat['slug'])) ?>">Abbrechen</a>
            </div>
        </form>
    </div>
</section>
