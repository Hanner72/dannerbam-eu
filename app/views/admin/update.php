<?php $r = updater_repo(); ?>
<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main" data-updater>
    <h1>System-Update</h1>

    <div class="stats">
        <div class="stat card"><span class="muted small">Installiert</span><b>v<?= e(APP_VERSION) ?></b></div>
        <div class="stat card"><span class="muted small">Verfügbar</span><b data-upd-remote>–</b></div>
        <div class="stat card"><span class="muted small">Quelle</span><b class="small"><a href="https://github.com/<?= e($r['owner'] . '/' . $r['repo']) ?>" target="_blank" rel="noopener"><?= e($r['owner'] . '/' . $r['repo']) ?></a></b><span class="muted small">Branch <?= e($r['branch']) ?><?= $r['token'] ? ' · privat (Token)' : '' ?></span></div>
    </div>

    <div class="card pad-l mt">
        <div class="head-row">
            <h2 class="h3">Updates</h2>
            <div class="btn-row">
                <button class="btn btn-ghost" data-upd="check"><?= icon('refresh') ?> Nach Updates suchen</button>
                <button class="btn btn-ghost" data-upd="backup"><?= icon('download') ?> DB-Backup jetzt</button>
            </div>
        </div>
        <div data-upd-status class="muted">Klicke auf „Nach Updates suchen“.</div>
        <div data-upd-changes class="prose changes" hidden></div>
        <div data-upd-run hidden class="mt">
            <div class="flash flash-info">Vor dem Update werden Datenbank und Programmcode automatisch gesichert. <code>config.php</code>, <code>storage/</code> und <code>media/</code> (Uploads) bleiben unangetastet. Datenbank-Änderungen werden automatisch eingespielt.</div>
            <button class="btn btn-accent btn-lg" data-upd="update"><?= icon('download') ?> Jetzt aktualisieren</button>
        </div>
        <pre class="console" data-upd-log hidden></pre>
    </div>

    <div class="split mt">
        <div class="card pad-l">
            <h2 class="h3">Server-Voraussetzungen</h2>
            <ul class="checklist">
                <?php foreach ($env as [$label, $ok]): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= e($label) ?></li><?php endforeach; ?>
            </ul>
            <p class="muted small">Automatisch bei jedem <code>git push</code>: <?= config('update.webhook_secret') ? '<b class="ok">Webhook aktiv</b> – ' . e(full_base_url()) . '/webhook.php' : 'Webhook inaktiv (<code>webhook_secret</code> in config.php setzen)' ?></p>
        </div>
        <div class="card pad-l">
            <h2 class="h3">Backups</h2>
            <?php if ($backups): ?>
                <ul class="backup-list small">
                    <?php foreach (array_slice($backups, 0, 12) as $b): ?>
                        <li><a href="<?= e(url('admin/update', ['dl' => $b['name']])) ?>"><?= e($b['name']) ?></a> <span class="muted"><?= e(human_size($b['size'])) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p class="muted small">Noch keine Backups.</p><?php endif; ?>
            <p class="muted small">Es werden die letzten 10 je Typ aufbewahrt (storage/backups).</p>
        </div>
    </div>

    <details class="card pad-l mt">
        <summary><strong>Changelog</strong></summary>
        <div class="prose small mt"><?= md($changelog) ?></div>
    </details>
</div>
</div></section>
