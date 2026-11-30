<section class="page-head">
    <div class="wrap">
        <h1>Forum</h1>
        <p class="muted">Fragen, Projekte, Feedback – hier wird gefachsimpelt.</p>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap">
        <div class="forum-cats">
            <?php foreach ($cats as $c): ?>
                <a class="forum-cat card" href="<?= e(url('forum/c/' . $c['slug'])) ?>">
                    <span class="forum-cat-icon"><?= icon('chat') ?></span>
                    <span class="forum-cat-main">
                        <strong><?= e($c['title']) ?></strong>
                        <span class="muted small"><?= e($c['description']) ?></span>
                    </span>
                    <span class="forum-cat-stats small"><b><?= (int)$c['thread_count'] ?></b> Themen<br><b><?= (int)$c['post_count'] ?></b> Beiträge</span>
                    <span class="forum-cat-last small">
                        <?php if ($c['last']): ?>
                            <span class="truncate"><?= e($c['last']['title']) ?></span>
                            <span class="muted"><?= e(time_ago($c['last']['last_post_at'])) ?><?= $c['last']['username'] ? ' · ' . e($c['last']['username']) : '' ?></span>
                        <?php else: ?><span class="muted">Noch keine Themen</span><?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="forum-stats muted small">
            <?= $stats['users'] ?> Mitglieder · <?= $stats['threads'] ?> Themen · <?= $stats['posts'] ?> Beiträge
            <?php if ($stats['newest']): ?> · Neuestes Mitglied: <strong><?= e($stats['newest']) ?></strong><?php endif; ?>
        </div>
    </div>
</section>
