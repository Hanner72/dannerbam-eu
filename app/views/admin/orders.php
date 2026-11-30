<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1>Bestellungen</h1>
    <div class="chips mb">
        <?php foreach (['pending' => 'Offen', 'paid' => 'Bezahlt', 'cancelled' => 'Storniert', 'all' => 'Alle'] as $k => $l): ?>
            <a class="chip <?= $status === $k ? 'active' : '' ?>" href="<?= e(url('admin/orders', ['status' => $k])) ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </div>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>Referenz</th><th>Datum</th><th>Kunde</th><th>Produkt</th><th>Betrag</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><code><?= e($o['reference']) ?></code></td>
                    <td class="small nowrap"><?= e(fmt_date($o['created_at'])) ?></td>
                    <td><?= e($o['username']) ?><div class="muted small"><?= e($o['email']) ?></div></td>
                    <td><?= e($o['title']) ?></td>
                    <td class="nowrap"><?= e(money((int)$o['price_cents'])) ?></td>
                    <td><span class="badge <?= ['paid' => 'badge-ok', 'pending' => 'badge-warn', 'cancelled' => ''][$o['status']] ?>"><?= ['paid' => 'Bezahlt', 'pending' => 'Offen', 'cancelled' => 'Storniert'][$o['status']] ?></span></td>
                    <td class="nowrap">
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                            <?php if ($o['status'] !== 'paid'): ?><button class="btn btn-xs btn-accent" name="do" value="paid">Als bezahlt markieren</button><?php endif; ?>
                            <?php if ($o['status'] === 'pending'): ?><button class="btn btn-xs btn-ghost" name="do" value="cancel">Stornieren</button><?php endif; ?>
                            <?php if ($o['status'] === 'paid'): ?><button class="btn btn-xs btn-ghost" name="do" value="pending" data-confirm-btn="Freischaltung zurücknehmen?">Zurücksetzen</button><?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="7" class="muted center">Keine Bestellungen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="muted small mt">Beim Markieren als „bezahlt“ erhält der Kunde eine E-Mail und die Downloads werden sofort freigeschaltet.</p>
</div>
</div></section>
