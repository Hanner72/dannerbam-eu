<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1>Dashboard</h1>
    <?php if ($storageOpen): ?>
        <div class="flash flash-error"><b>Sicherheitswarnung:</b> Das Verzeichnis <code>storage/</code> ist von außen erreichbar – <code>.htaccess</code> wird vom Server ignoriert (AllowOverride). Datenbank und Bezahl-Downloads sind nur durch ihre Zufallsnamen geschützt. Bitte beim Hoster .htaccess aktivieren lassen.</div>
    <?php endif; ?>
<?php if (!setting('youtube_channel_id')): ?>
        <div class="flash flash-info">Tipp: Trage unter <a href="<?= e(url('admin/settings')) ?>">Einstellungen</a> deine YouTube-Kanal-ID ein, damit Videos auf der Startseite erscheinen.</div>
    <?php endif; ?>
    <div class="stats">
        <div class="stat card"><span class="muted small">Benutzer</span><b><?= $stats['users'] ?></b></div>
        <div class="stat card"><span class="muted small">Produkte</span><b><?= $stats['products'] ?></b></div>
        <div class="stat card"><span class="muted small">Downloads (30 T.)</span><b><?= $stats['dl30'] ?></b><span class="muted small"><?= $stats['downloads'] ?> gesamt</span></div>
        <a class="stat card" href="<?= e(url('admin/orders', ['status' => 'open'])) ?>"><span class="muted small">Zahlung offen</span><b><?= $stats['pending'] ?></b></a>
        <a class="stat card" href="<?= e(url('admin/orders', ['status' => 'toship'])) ?>"><span class="muted small">Zu versenden</span><b><?= $stats['toship'] ?></b></a>
        <div class="stat card"><span class="muted small">Umsatz</span><b><?= e(money($stats['revenue']) === 'Gratis' ? '0,00 €' : money($stats['revenue'])) ?></b></div>
        <div class="stat card"><span class="muted small">Forenbeiträge</span><b><?= $stats['posts'] ?></b></div>
    </div>
    <div class="split mt-l">
        <div>
            <h2 class="h3">Neueste Beiträge</h2>
            <div class="list-card">
                <?php foreach ($latestPosts as $lp): ?>
                    <a class="list-row" href="<?= e(url('forum/t/' . $lp['tid'])) ?>#p<?= (int)$lp['id'] ?>"><span class="list-main"><strong><?= e($lp['title']) ?></strong><span class="muted small"><?= e($lp['username'] ?? '–') ?> · <?= e(time_ago($lp['created_at'])) ?> · <?= e(excerpt($lp['body'], 70)) ?></span></span></a>
                <?php endforeach; ?>
                <?php if (!$latestPosts): ?><div class="list-row muted">Noch keine Beiträge</div><?php endif; ?>
            </div>
        </div>
        <div>
            <h2 class="h3">Top-Downloads</h2>
            <div class="list-card">
                <?php foreach ($topProducts as $tp): ?>
                    <a class="list-row" href="<?= e(url('shop/' . $tp['slug'])) ?>"><span class="list-main"><strong><?= e($tp['title']) ?></strong></span><span class="muted"><?= (int)$tp['downloads_count'] ?></span></a>
                <?php endforeach; ?>
                <?php if (!$topProducts): ?><div class="list-row muted">Noch keine Produkte – <a href="<?= e(url('admin/product/new')) ?>">erstes anlegen</a></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
</div></section>
