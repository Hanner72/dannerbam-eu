<section class="page-head">
    <div class="wrap">
        <nav class="crumbs"><a href="<?= e(url('forum')) ?>">Forum</a></nav>
        <div class="head-row">
            <div>
                <h1><?= e($cat['title']) ?></h1>
                <p class="muted"><?= e($cat['description']) ?></p>
            </div>
            <?php if ($cat['slug'] !== 'ankuendigungen' || is_admin()): ?>
                <a class="btn btn-accent" href="<?= e(url('forum/new/' . $cat['slug'])) ?>"><?= icon('edit') ?> Neues Thema</a>
            <?php endif; ?>
        </div>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap">
        <?php if ($threads): ?>
            <div class="list-card">
                <?php foreach ($threads as $t): ?>
                    <a class="list-row thread-row" href="<?= e(url('forum/t/' . $t['id'])) ?>">
                        <span class="avatar" style="--h:<?= crc32((string)$t['author']) % 360 ?>"><?= e(mb_strtoupper(mb_substr((string)($t['author'] ?? '?'), 0, 1))) ?></span>
                        <span class="list-main">
                            <strong>
                                <?php if ($t['pinned']): ?><span class="badge badge-accent">Angepinnt</span><?php endif; ?>
                                <?php if ($t['locked']): ?><?= icon('lock', 'ico-s') ?><?php endif; ?>
                                <?= e($t['title']) ?>
                            </strong>
                            <span class="muted small">von <?= e($t['author'] ?? 'gelöscht') ?> · <?= e(fmt_date($t['created_at'])) ?></span>
                        </span>
                        <span class="thread-stats small muted"><b><?= (int)$t['reply_count'] ?></b> Antw.<br><b><?= (int)$t['views'] ?></b> Aufr.</span>
                        <span class="thread-last small muted"><?= e(time_ago($t['last_post_at'])) ?><br><?= e($t['last_user'] ?? '') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'route' => 'forum/c/' . $cat['slug']]); ?>
        <?php else: ?>
            <div class="empty">Hier ist es noch ruhig. Starte das erste Thema!</div>
        <?php endif; ?>
    </div>
</section>
