<?php $payInfo = setting('payment_info'); $paypal = setting('paypal_me'); ?>
<section class="page-head">
    <div class="wrap head-row">
        <div class="head-user">
            <span class="avatar avatar-lg" style="--h:<?= crc32($u['username']) % 360 ?>"><?= e(mb_strtoupper(mb_substr($u['username'], 0, 1))) ?></span>
            <div><h1><?= e($u['username']) ?></h1><p class="muted">Mitglied seit <?= e(fmt_date($u['created_at'], false)) ?></p></div>
        </div>
        <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button class="btn btn-ghost"><?= icon('logout') ?> Abmelden</button></form>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap split split-2-1">
        <div>
            <h2 class="h3">Meine Käufe</h2>
            <?php if ($orders): ?>
                <div class="list-card">
                    <?php foreach ($orders as $o): ?>
                        <div class="list-row order-row">
                            <span class="list-main">
                                <a href="<?= e(url('shop/' . $o['slug'])) ?>"><strong><?= e($o['title']) ?></strong></a>
                                <span class="muted small"><?= e($o['reference']) ?> · <?= e(fmt_date($o['created_at'], false)) ?> · <?= e(money((int)$o['price_cents'])) ?></span>
                                <?php if ($o['status'] === 'pending'): ?>
                                    <div class="payinfo">
                                        <strong>Zahlung ausstehend</strong> – bitte <b><?= e(money((int)$o['price_cents'])) ?></b> mit Verwendungszweck <code><?= e($o['reference']) ?></code> überweisen.
                                        <?php if ($payInfo): ?><div class="prose small"><?= md($payInfo) ?></div><?php endif; ?>
                                        <?php if ($paypal): ?>
                                            <a class="btn btn-sm btn-accent" target="_blank" rel="noopener" href="<?= e(rtrim($paypal, '/') . '/' . number_format($o['price_cents'] / 100, 2, '.', '') . 'EUR') ?>">Mit PayPal zahlen</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </span>
                            <?php if ($o['status'] === 'paid'): ?>
                                <a class="btn btn-sm btn-accent" href="<?= e(url('shop/' . $o['slug'])) ?>"><?= icon('download') ?> Downloads</a>
                            <?php else: ?>
                                <form method="post" data-confirm="Bestellung stornieren?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel_order"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><button class="btn btn-xs btn-ghost">Stornieren</button></form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty">Noch keine Käufe. <a href="<?= e(url('shop')) ?>">Zum Shop →</a></div>
            <?php endif; ?>

            <h2 class="h3 mt-l">Meine Forenthemen</h2>
            <?php if ($myThreads): ?>
                <div class="list-card">
                    <?php foreach ($myThreads as $t): ?>
                        <a class="list-row" href="<?= e(url('forum/t/' . $t['id'])) ?>"><span class="list-main"><strong><?= e($t['title']) ?></strong><span class="muted small"><?= (int)$t['reply_count'] ?> Antworten · <?= e(time_ago($t['last_post_at'])) ?></span></span></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty">Noch keine Themen erstellt.</div>
            <?php endif; ?>
        </div>
        <div>
            <?php partial('partials/errors', ['errors' => $errors]); ?>
            <form class="card pad form" method="post">
                <?= csrf_field() ?><input type="hidden" name="do" value="email">
                <h2 class="h3">E-Mail</h2>
                <label class="field"><input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
                <button class="btn btn-ghost btn-sm">Speichern</button>
            </form>
            <form class="card pad form mt" method="post">
                <?= csrf_field() ?><input type="hidden" name="do" value="password">
                <h2 class="h3">Passwort ändern</h2>
                <label class="field"><span>Aktuelles Passwort</span><input type="password" name="current" autocomplete="current-password" required></label>
                <label class="field"><span>Neues Passwort</span><input type="password" name="new" minlength="8" autocomplete="new-password" required></label>
                <label class="field"><span>Wiederholen</span><input type="password" name="new2" minlength="8" autocomplete="new-password" required></label>
                <button class="btn btn-ghost btn-sm">Passwort ändern</button>
            </form>
        </div>
    </div>
</section>
