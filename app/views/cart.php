<?php /** @var array $items @var bool $needsShipping */ $sum = array_sum(array_column($items, 'sum')); ?>
<section class="page-head">
    <div class="wrap wrap-mid"><h1>Warenkorb</h1></div>
</section>
<section class="section section-tight">
    <div class="wrap wrap-mid">
        <?php if (!$items): ?>
            <div class="empty">Dein Warenkorb ist leer. <a href="<?= e(url('shop')) ?>">Zum Shop →</a></div>
        <?php else: ?>
            <form method="post" action="<?= e(url('shop/cart')) ?>" class="card cart" data-cart>
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="update">
                <?php /* Standard-Button zuerst: Enter in einem Mengenfeld speichert die Mengen (statt einen Artikel zu entfernen) */ ?>
                <button type="submit" class="visually-hidden" tabindex="-1" aria-hidden="true">Mengen speichern</button>
                <?php foreach ($items as $i): $p = $i['product']; ?>
                    <div class="cart-row">
                        <a class="cart-thumb" href="<?= e(url('shop/' . $p['slug'])) ?>">
                            <?php if ($p['cover_image']): ?><img src="<?= e(media_url($p['cover_image'])) ?>" alt=""><?php else: ?><?= icon('cube') ?><?php endif; ?>
                        </a>
                        <div class="cart-main">
                            <a href="<?= e(url('shop/' . $p['slug'])) ?>"><strong><?= e($i['title']) ?></strong></a>
                            <div class="small muted">
                                <span class="kind-tag kind-<?= e($i['kind']) ?>"><?= icon($i['kind'] === 'physical' ? 'box' : 'download', 'ico-s') ?> <?= $i['kind'] === 'physical' ? 'Gedrucktes Teil' : 'Download' ?></span>
                                <?= $i['variant_label'] ? ' · ' . e($i['variant_label']) : '' ?> · <?= e(money($i['price'])) ?>
                            </div>
                            <?php if ($i['variant_description'] !== ''): ?><div class="small muted"><?= e($i['variant_description']) ?></div><?php endif; ?>
                        </div>
                        <div class="cart-qty">
                            <?php if ($i['kind'] === 'physical'): ?>
                                <div class="stepper" data-stepper>
                                    <button type="button" class="btn btn-xs btn-ghost" data-step="-1" aria-label="Weniger">−</button>
                                    <input type="number" name="qty[<?= e($i['key']) ?>]" value="<?= (int)$i['qty'] ?>" min="1" max="<?= $i['variant'] && $i['variant']['stock'] !== null ? min(99, (int)$i['variant']['stock']) : 99 ?>" inputmode="numeric" aria-label="Menge">
                                    <button type="button" class="btn btn-xs btn-ghost" data-step="1" aria-label="Mehr">+</button>
                                </div>
                            <?php else: ?>
                                <span class="muted small" title="Downloads gibt es je Variante nur einmal">1× Download</span>
                            <?php endif; ?>
                        </div>
                        <div class="cart-sum"><?= e(money($i['sum'])) ?></div>
                        <button class="btn btn-xs btn-ghost btn-danger-text" name="remove" value="<?= e($i['key']) ?>" title="Entfernen" aria-label="Entfernen"><?= icon('trash') ?></button>
                    </div>
                <?php endforeach; ?>
                <div class="cart-foot">
                    <button class="btn btn-ghost btn-sm" data-cart-update><?= icon('refresh') ?> Mengen aktualisieren</button>
                    <div class="cart-total">
                        <span class="muted">Zwischensumme</span> <b><?= e($sum === 0 ? '0,00 €' : money($sum)) ?></b>
                        <?php if ($needsShipping): ?><div class="muted small">zzgl. Versand (an der Kasse wählbar)</div><?php endif; ?>
                    </div>
                </div>
            </form>
            <div class="form-actions">
                <a class="btn btn-ghost" href="<?= e(url('shop')) ?>">Weiter einkaufen</a>
                <a class="btn btn-accent btn-lg push-right" href="<?= e(url('shop/checkout')) ?>">Zur Kasse <?= icon('arrow-right') ?></a>
            </div>
            <?php if (!user()): ?><p class="muted small" style="text-align:right">Für die Bestellung brauchst du ein Konto – <a href="<?= e(url('login', ['next' => url('shop/checkout')])) ?>">anmelden</a> oder <a href="<?= e(url('register')) ?>">registrieren</a>.</p><?php endif; ?>
        <?php endif; ?>
    </div>
</section>
