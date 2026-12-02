<?php $st = order_statuses(); ?>
<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1>Bestellungen</h1>
    <div class="chips mb">
        <?php foreach (['open' => 'Zahlung offen', 'toship' => 'Zu versenden', 'paid' => 'Bezahlt', 'shipped' => 'Versendet', 'cancelled' => 'Storniert', 'all' => 'Alle'] as $k => $l): ?>
            <a class="chip <?= $status === $k ? 'active' : '' ?>" href="<?= e(url('admin/orders', ['status' => $k])) ?>"><?= $l ?><?= !empty($counts[$k]) ? ' (' . $counts[$k] . ')' : '' ?></a>
        <?php endforeach; ?>
    </div>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>Referenz</th><th>Datum</th><th>Kunde</th><th>Positionen</th><th>Betrag</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr class="row-link" onclick="location.href='<?= e(url('admin/order/' . $o['id'])) ?>'">
                    <td><a href="<?= e(url('admin/order/' . $o['id'])) ?>"><code><?= e($o['reference']) ?></code></a></td>
                    <td class="small nowrap"><?= e(fmt_date($o['created_at'])) ?></td>
                    <td><?= e($o['username']) ?><div class="muted small"><?= e($o['email']) ?></div></td>
                    <td class="small"><?php if ($o['physical']): ?><span class="kind-tag kind-physical" title="enthält gedruckte Teile"><?= icon('box', 'ico-s') ?></span> <?php endif; ?><?= e(excerpt((string)$o['summary'], 90)) ?></td>
                    <td class="nowrap"><?= (int)$o['total_cents'] === 0 ? '0,00 €' : e(money((int)$o['total_cents'])) ?></td>
                    <td><span class="badge <?= ['paid' => 'badge-ok', 'shipped' => 'badge-ok', 'pending' => 'badge-warn'][$o['status']] ?? '' ?>"><?= e($st[$o['status']] ?? $o['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="6" class="muted center">Keine Bestellungen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div></section>
