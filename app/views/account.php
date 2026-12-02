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
            <h2 class="h3">Meine Bestellungen</h2>
            <?php if ($orders): $st = order_statuses(); ?>
                <div class="orders">
                    <?php foreach ($orders as $o): ?>
                        <div class="card order-card status-<?= e($o['status']) ?>" id="order-<?= (int)$o['id'] ?>">
                            <div class="order-head">
                                <div><strong><?= e($o['reference']) ?></strong> <span class="muted small">· <?= e(fmt_date($o['created_at'])) ?></span></div>
                                <span class="badge <?= ['paid' => 'badge-ok', 'shipped' => 'badge-ok', 'pending' => 'badge-warn'][$o['status']] ?? '' ?>"><?= e($st[$o['status']] ?? $o['status']) ?></span>
                            </div>
                            <ul class="order-items">
                                <?php foreach ($o['items'] as $i): ?>
                                    <li>
                                        <span class="kind-tag kind-<?= e($i['kind']) ?>"><?= icon($i['kind'] === 'physical' ? 'box' : 'download', 'ico-s') ?></span>
                                        <span class="grow"><?= (int)$i['qty'] ?>× <?php if ($i['slug']): ?><a href="<?= e(url('shop/' . $i['slug'])) ?>"><?= e($i['title']) ?></a><?php else: ?><?= e($i['title']) ?><?php endif; ?><?= $i['variant_label'] ? ' <span class="muted">– ' . e($i['variant_label']) . '</span>' : '' ?></span>
                                        <?php if ($i['kind'] === 'download' && in_array($o['status'], ['paid', 'shipped'], true) && $i['slug']): ?>
                                            <a class="btn btn-xs btn-green" href="<?= e(url('shop/' . $i['slug'])) ?>#dateien"><?= icon('download') ?> Dateien</a>
                                        <?php endif; ?>
                                        <span class="nowrap"><?= e(money((int)$i['price_cents'] * (int)$i['qty']) === 'Gratis' ? '0,00 €' : money((int)$i['price_cents'] * (int)$i['qty'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                                <?php if ($o['shipping_method']): ?>
                                    <li><span class="kind-tag"><?= icon('box', 'ico-s') ?></span><span class="grow muted">Versand: <?= e($o['shipping_method']) ?></span><span class="nowrap"><?= (int)$o['shipping_cents'] === 0 ? '0,00 €' : e(money((int)$o['shipping_cents'])) ?></span></li>
                                <?php endif; ?>
                            </ul>
                            <div class="order-total"><span class="muted">Gesamt</span> <b><?= (int)$o['total_cents'] === 0 ? '0,00 €' : e(money((int)$o['total_cents'])) ?></b></div>
                            <?php if ($o['status'] === 'shipped'): ?>
                                <div class="flash flash-success small">Versendet am <?= e(fmt_date($o['shipped_at'], false)) ?><?= $o['tracking'] ? ' · Sendungsnummer: <b>' . e($o['tracking']) . '</b>' : '' ?></div>
                            <?php elseif ($o['status'] === 'paid' && order_has_physical((int)$o['id'])): ?>
                                <div class="flash flash-info small">Bezahlt – dein Teil wird gedruckt bzw. für den Versand vorbereitet.</div>
                            <?php endif; ?>
                            <?php if ($o['status'] === 'pending'): ?>
                                <div class="payinfo">
                                    <strong>Zahlung ausstehend</strong> – bitte <b><?= e(money((int)$o['total_cents'])) ?></b> mit Verwendungszweck <code><?= e($o['reference']) ?></code> überweisen.
                                    <?php if ($payInfo): ?><div class="prose small"><?= md($payInfo) ?></div><?php endif; ?>
                                    <div class="btn-row">
                                        <?php if ($paypal): ?>
                                            <a class="btn btn-sm btn-accent" target="_blank" rel="noopener" href="<?= e(rtrim($paypal, '/') . '/' . number_format($o['total_cents'] / 100, 2, '.', '') . 'EUR') ?>">Mit PayPal zahlen</a>
                                        <?php endif; ?>
                                        <form method="post" data-confirm="Bestellung stornieren?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel_order"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"><button class="btn btn-sm btn-ghost">Stornieren</button></form>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if ($o['ship_name']): ?>
                                <details class="small muted mt"><summary>Lieferadresse</summary><?= nl2br(e($o['ship_name'] . "\n" . $o['ship_street'] . "\n" . $o['ship_zip'] . ' ' . $o['ship_city'] . "\n" . $o['ship_country'])) ?></details>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty">Noch keine Bestellungen. <a href="<?= e(url('shop')) ?>">Zum Shop →</a></div>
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
