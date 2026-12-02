<?php
/** @var array $items @var bool $needsShipping @var bool $hasDigital @var array $methods @var int $itemsCents @var array $in @var array $errors */
$paidDigital = (bool)array_filter($items, fn($i) => $i['kind'] === 'download' && $i['price'] > 0);
?>
<section class="page-head">
    <div class="wrap"><nav class="crumbs"><a href="<?= e(url('shop/cart')) ?>">Warenkorb</a></nav><h1>Kasse</h1></div>
</section>
<section class="section section-tight">
    <div class="wrap">
        <?php partial('partials/errors', ['errors' => $errors]); ?>
        <form method="post" class="form checkout" data-checkout>
            <?= csrf_field() ?>
            <input type="hidden" name="expected_items" value="<?= (int)$itemsCents ?>">
            <div class="checkout-main">
                <?php if ($needsShipping): ?>
                    <div class="card pad-l">
                        <h2 class="h3">Versand</h2>
                        <div class="ship-methods">
                            <?php foreach ($methods as $idx => $m): $cost = shipping_for($m, $itemsCents); ?>
                                <label class="variant-opt">
                                    <input type="radio" name="method" value="<?= (int)$idx ?>" data-ship-cents="<?= $cost ?>" data-pickup="<?= $m['cents'] === 0 && stripos($m['name'], 'abhol') !== false ? 1 : 0 ?>" <?= $in['method'] === $idx ? 'checked' : '' ?> required>
                                    <span class="variant-main"><strong><?= e($m['name']) ?></strong></span>
                                    <span class="variant-price"><?= $cost === 0 ? 'kostenlos' : e(money($cost)) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if (setting('free_shipping_from')): ?><p class="muted small">Versandkostenfrei ab <?= e(money((int)round((float)str_replace(',', '.', setting('free_shipping_from')) * 100))) ?>.</p><?php endif; ?>

                        <h2 class="h3 mt">Lieferadresse</h2>
                        <div class="form-grid">
                            <label class="field"><span>Name</span><input name="name" value="<?= e($in['name']) ?>" autocomplete="name" required></label>
                            <label class="field" data-addr><span>Straße &amp; Hausnummer</span><input name="street" value="<?= e($in['street']) ?>" autocomplete="street-address"></label>
                            <label class="field" data-addr><span>PLZ</span><input name="zip" value="<?= e($in['zip']) ?>" autocomplete="postal-code"></label>
                            <label class="field" data-addr><span>Ort</span><input name="city" value="<?= e($in['city']) ?>" autocomplete="address-level2"></label>
                            <label class="field" data-addr><span>Land</span><input name="country" value="<?= e($in['country']) ?>" autocomplete="country-name"></label>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card pad-l <?= $needsShipping ? 'mt' : '' ?>">
                    <label class="field"><span>Anmerkung <span class="muted">(optional – z.B. Farbwunsch)</span></span><textarea name="note" rows="3" maxlength="1000"><?= e($in['note']) ?></textarea></label>
                    <label class="check"><input type="checkbox" name="terms" value="1" required> Ich akzeptiere die <a href="<?= e(url('page/agb')) ?>" target="_blank">AGB</a> und habe die <a href="<?= e(url('page/widerruf')) ?>" target="_blank">Widerrufsbelehrung</a> gelesen.</label>
                    <?php if ($paidDigital): ?>
                        <label class="check"><input type="checkbox" name="digital_consent" value="1" required> Ich stimme zu, dass die Downloads sofort nach Zahlungseingang bereitgestellt werden, und weiß, dass ich dadurch mein Widerrufsrecht für die digitalen Inhalte verliere.</label>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="checkout-side card pad-l">
                <h2 class="h3">Deine Bestellung</h2>
                <ul class="summary">
                    <?php foreach ($items as $i): ?>
                        <li><span><?= (int)$i['qty'] ?>× <?= e($i['title']) ?><?php if ($i['variant_label']): ?><br><span class="muted small"><?= e($i['variant_label']) ?> · <?= $i['kind'] === 'physical' ? 'gedruckt' : 'Download' ?></span><?php endif; ?></span><b><?= e(money($i['sum']) === 'Gratis' ? '0,00 €' : money($i['sum'])) ?></b></li>
                    <?php endforeach; ?>
                    <?php if ($needsShipping): ?><li><span>Versand</span><b data-ship-display>–</b></li><?php endif; ?>
                </ul>
                <div class="summary-total"><span>Gesamt</span><b data-total-display data-items="<?= (int)$itemsCents ?>"><?= e($itemsCents === 0 ? '0,00 €' : money($itemsCents)) ?></b></div>
                <p class="muted small">Bezahlung per Überweisung<?= setting('paypal_me') ? ' oder PayPal' : '' ?> – die Daten bekommst du nach dem Absenden.</p>
                <button class="btn btn-accent btn-lg btn-block">Zahlungspflichtig bestellen</button>
            </aside>
        </form>
    </div>
</section>
