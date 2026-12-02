<?php
/** @var array $o @var array $items */
$st = order_statuses();
$hasPhysical = (bool)array_filter($items, fn($i) => $i['kind'] === 'physical');
?>
<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <nav class="crumbs"><a href="<?= e(url('admin/orders')) ?>">Bestellungen</a></nav>
    <div class="head-row">
        <h1><?= e($o['reference']) ?></h1>
        <span class="badge <?= ['paid' => 'badge-ok', 'shipped' => 'badge-ok', 'pending' => 'badge-warn'][$o['status']] ?? '' ?>"><?= e($st[$o['status']] ?? $o['status']) ?></span>
    </div>

    <div class="split split-2-1">
        <div>
            <div class="card pad-l">
                <h2 class="h3">Positionen</h2>
                <ul class="order-items">
                    <?php foreach ($items as $i): ?>
                        <li>
                            <span class="kind-tag kind-<?= e($i['kind']) ?>"><?= icon($i['kind'] === 'physical' ? 'box' : 'download', 'ico-s') ?></span>
                            <span class="grow"><b><?= (int)$i['qty'] ?>×</b> <?= $i['slug'] ? '<a href="' . e(url('shop/' . $i['slug'])) . '" target="_blank">' . e($i['title']) . '</a>' : e($i['title']) ?>
                                <?= $i['variant_label'] ? '<span class="muted"> – ' . e($i['variant_label']) . '</span>' : '' ?>
                                <span class="muted small"> · <?= $i['kind'] === 'physical' ? 'drucken & versenden' : 'Download' ?></span></span>
                            <span class="nowrap"><?= e(money((int)$i['price_cents'] * (int)$i['qty'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <?php if ($o['shipping_method']): ?>
                        <li><span class="kind-tag"><?= icon('box', 'ico-s') ?></span><span class="grow">Versand: <?= e($o['shipping_method']) ?></span><span><?= (int)$o['shipping_cents'] === 0 ? '0,00 €' : e(money((int)$o['shipping_cents'])) ?></span></li>
                    <?php endif; ?>
                </ul>
                <div class="order-total"><span class="muted">Gesamt</span> <b><?= (int)$o['total_cents'] === 0 ? '0,00 €' : e(money((int)$o['total_cents'])) ?></b></div>
                <?php if ($o['note']): ?><div class="flash flash-info mt"><b>Anmerkung des Kunden:</b><br><?= nl2br(e($o['note'])) ?></div><?php endif; ?>
            </div>

            <div class="card pad-l mt">
                <h2 class="h3">Aktionen</h2>
                <div class="btn-row">
                    <?php if (in_array($o['status'], ['pending', 'cancelled'], true)): ?>
                        <form method="post"><?= csrf_field() ?><button class="btn btn-accent" name="do" value="paid" data-confirm-btn="Zahlung eingegangen? Der Kunde wird benachrichtigt<?= $hasPhysical ? '' : ' und die Downloads freigeschaltet' ?>."><?= icon('check') ?> Zahlung eingegangen</button></form>
                    <?php endif; ?>
                    <?php if (in_array($o['status'], ['pending', 'paid'], true)): ?>
                        <form method="post"><?= csrf_field() ?><button class="btn btn-ghost btn-danger-text" name="do" value="cancel" data-confirm-btn="Bestellung stornieren?">Stornieren</button></form>
                    <?php endif; ?>
                    <?php if (in_array($o['status'], ['paid', 'shipped'], true)): ?>
                        <form method="post"><?= csrf_field() ?><button class="btn btn-ghost" name="do" value="pending" data-confirm-btn="Zurück auf „Zahlung offen“? Downloads werden wieder gesperrt.">Zahlung zurücksetzen</button></form>
                    <?php endif; ?>
                </div>
                <?php if ($hasPhysical && $o['status'] === 'paid'): ?>
                    <form method="post" class="inline-form mt">
                        <?= csrf_field() ?>
                        <input name="tracking" placeholder="Sendungsnummer (optional)" style="max-width:260px">
                        <button class="btn btn-green" name="do" value="shipped"><?= icon('box') ?> Als versendet markieren</button>
                    </form>
                <?php elseif ($o['status'] === 'shipped'): ?>
                    <form method="post" class="inline-form mt">
                        <?= csrf_field() ?>
                        <input name="tracking" value="<?= e($o['tracking']) ?>" placeholder="Sendungsnummer" style="max-width:260px">
                        <button class="btn btn-ghost btn-sm" name="do" value="tracking">Sendungsnummer speichern</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="card pad-l">
                <h2 class="h3">Kunde</h2>
                <p><b><?= e($o['username']) ?></b><br><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></p>
                <?php if ($o['ship_name']): ?>
                    <h2 class="h3">Lieferadresse</h2>
                    <p class="address"><?= nl2br(e($o['ship_name'] . "\n" . $o['ship_street'] . "\n" . $o['ship_zip'] . ' ' . $o['ship_city'] . "\n" . $o['ship_country'])) ?></p>
                <?php endif; ?>
                <dl class="meta-list small">
                    <dt>Bestellt</dt><dd><?= e(fmt_date($o['created_at'])) ?></dd>
                    <?php if ($o['paid_at']): ?><dt>Bezahlt</dt><dd><?= e(fmt_date($o['paid_at'])) ?></dd><?php endif; ?>
                    <?php if ($o['shipped_at']): ?><dt>Versendet</dt><dd><?= e(fmt_date($o['shipped_at'])) ?></dd><?php endif; ?>
                    <?php if ($o['tracking']): ?><dt>Sendung</dt><dd><?= e($o['tracking']) ?></dd><?php endif; ?>
                </dl>
            </div>
        </div>
    </div>
</div>
</div></section>
