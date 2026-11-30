<?php $me = user(); ?>
<section class="page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= e(url('forum')) ?>">Forum</a> / <a href="<?= e(url('forum/c/' . $t['cat_slug'])) ?>"><?= e($t['cat_title']) ?></a></nav>
        <h1><?php if ($t['locked']): ?><?= icon('lock') ?> <?php endif; ?><?= e($t['title']) ?></h1>
        <?php if (is_admin()): ?>
        <div class="modbar">
            <form method="post" action="<?= e(url('forum/mod/' . $t['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="pin"><button class="btn btn-sm btn-ghost"><?= $t['pinned'] ? 'Lösen' : 'Anpinnen' ?></button></form>
            <form method="post" action="<?= e(url('forum/mod/' . $t['id'])) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="lock"><button class="btn btn-sm btn-ghost"><?= $t['locked'] ? 'Öffnen' : 'Schließen' ?></button></form>
            <form method="post" action="<?= e(url('forum/mod/' . $t['id'])) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="do" value="move">
                <select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $c['id'] == $t['category_id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select>
                <button class="btn btn-sm btn-ghost">Verschieben</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap wrap-mid">
        <?php foreach ($posts as $post): ?>
            <article class="post card" id="p<?= (int)$post['id'] ?>">
                <header class="post-head">
                    <span class="avatar" style="--h:<?= crc32((string)$post['username']) % 360 ?>"><?= e(mb_strtoupper(mb_substr((string)($post['username'] ?? '?'), 0, 1))) ?></span>
                    <div>
                        <strong><?= e($post['username'] ?? 'Gelöschter Benutzer') ?></strong>
                        <?php if (($post['role'] ?? '') === 'admin'): ?><span class="badge badge-accent">Admin</span><?php endif; ?>
                        <div class="muted small"><?= e(fmt_date($post['created_at'])) ?><?= $post['edited_at'] ? ' · bearbeitet' : '' ?><?= $post['username'] ? ' · ' . (int)$post['user_posts'] . ' Beiträge' : '' ?></div>
                    </div>
                    <a class="post-link muted small" href="#p<?= (int)$post['id'] ?>">#<?= (int)$post['id'] ?></a>
                </header>
                <div class="prose post-body"><?= md($post['body']) ?></div>
                <?php if ($me && ((int)$post['user_id'] === (int)$me['id'] || is_admin())): ?>
                    <footer class="post-actions">
                        <a class="btn btn-xs btn-ghost" href="<?= e(url('forum/edit/' . $post['id'])) ?>"><?= icon('edit') ?> Bearbeiten</a>
                        <form method="post" action="<?= e(url('forum/delete/' . $post['id'])) ?>" data-confirm="<?= (int)$post['id'] === $firstId ? 'Ganzes Thema löschen?' : 'Beitrag löschen?' ?>">
                            <?= csrf_field() ?><button class="btn btn-xs btn-ghost btn-danger-text"><?= icon('trash') ?> Löschen</button>
                        </form>
                    </footer>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>

        <?php partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'route' => 'forum/t/' . $t['id']]); ?>

        <?php if ($t['locked'] && !is_admin()): ?>
            <div class="empty"><?= icon('lock') ?> Dieses Thema ist geschlossen.</div>
        <?php elseif ($me): ?>
            <form class="card pad reply-form" method="post" action="<?= e(url('forum/reply/' . $t['id'])) ?>">
                <?= csrf_field() ?>
                <h2 class="h3">Antworten</h2>
                <?php partial('partials/editor', ['name' => 'body', 'value' => '', 'rows' => 6, 'required' => true]); ?>
                <button class="btn btn-accent mt">Antwort senden</button>
            </form>
        <?php else: ?>
            <div class="empty"><a href="<?= e(url('login', ['next' => $_SERVER['REQUEST_URI'] ?? ''])) ?>">Melde dich an</a> oder <a href="<?= e(url('register')) ?>">registriere dich</a>, um mitzudiskutieren.</div>
        <?php endif; ?>
    </div>
</section>
