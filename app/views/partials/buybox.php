<?php
/**
 * Kaufbox auf der Produktseite.
 * @var array $p @var array $variants @var array $variantFiles @var array $files @var array $access @var ?array $pendingOrder
 */
$byKind = ['download' => [], 'physical' => []];
foreach ($variants as $v) $byKind[$v['kind']][] = $v;
$kinds = array_keys(array_filter($byKind));
$info = product_price_info($p);
$fileNames = array_column($files, null, 'id');
$hasFreeDownload = (bool)array_filter($byKind['download'], fn($v) => (int)$v['price_cents'] === 0);
?>
<div class="buybox card" data-buybox>
    <?php if ($variants): ?>
        <div class="buybox-price <?= $info['min'] === 0 && !$info['from'] ? 'price-free' : '' ?>" data-buybox-price><?= e(price_label($info)) ?></div>

        <form method="post" action="<?= e(url('shop/cart')) ?>" class="buyform">
            <?= csrf_field() ?>
            <input type="hidden" name="do" value="add">
            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">

            <?php if (count($kinds) > 1): ?>
                <div class="segmented" role="tablist">
                    <?php foreach ($kinds as $i => $k): ?>
                        <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-kind-tab="<?= e($k) ?>">
                            <?= icon($k === 'physical' ? 'box' : 'download') ?> <?= $k === 'physical' ? 'Gedrucktes Teil' : '3D-Dateien' ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($kinds as $i => $k): ?>
                <fieldset class="variant-group" data-kind-group="<?= e($k) ?>" <?= $i > 0 && count($kinds) > 1 ? 'data-hidden-initially' : '' ?>>
                    <legend class="small muted"><?= $k === 'physical' ? 'Fertig gedruckt & versendet – Größe/Ausführung wählen:' : 'Download der Konstruktionsdateien – Variante wählen:' ?></legend>
                    <?php foreach ($byKind[$k] as $v):
                        $soldOut = $v['kind'] === 'physical' && $v['stock'] !== null && (int)$v['stock'] <= 0;
                        $vf = $variantFiles[$v['id']] ?? [];
                        $free = (int)$v['price_cents'] === 0;
                    ?>
                        <label class="variant-opt <?= $soldOut ? 'soldout' : '' ?>">
                            <input type="radio" name="variant_id" value="<?= (int)$v['id'] ?>" <?= $soldOut ? 'disabled' : '' ?>
                                data-price="<?= e($free ? 'Gratis' : money((int)$v['price_cents'])) ?>" data-kind="<?= e($v['kind']) ?>" data-free="<?= $free && $v['kind'] === 'download' ? 1 : 0 ?>">
                            <span class="variant-main">
                                <strong><?= e($v['label']) ?></strong>
                                <?php if (($v['description'] ?? '') !== ''): ?><span class="variant-desc-text small"><?= e($v['description']) ?></span><?php endif; ?>
                                <span class="muted small">
                                    <?php if ($v['kind'] === 'download'): ?>
                                        <?= $vf ? e(implode(', ', array_map(fn($id) => $fileNames[$id]['label'] ?? $fileNames[$id]['original_name'] ?? '', array_filter($vf, fn($id) => isset($fileNames[$id]))))) : 'alle Dateien' ?>
                                    <?php elseif ($soldOut): ?>
                                        ausverkauft
                                    <?php elseif ($v['stock'] !== null && (int)$v['stock'] <= 5): ?>
                                        nur noch <?= (int)$v['stock'] ?> Stück
                                    <?php else: ?>
                                        lieferbar
                                    <?php endif; ?>
                                </span>
                            </span>
                            <span class="variant-price <?= $free ? 'price-free' : '' ?>"><?= e($free ? 'Gratis' : money((int)$v['price_cents'])) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>
            <?php endforeach; ?>

            <div class="buy-row">
                <label class="qty" data-qty hidden><span class="small muted">Menge</span><input type="number" name="qty" value="1" min="1" max="99"></label>
                <button class="btn btn-accent btn-lg grow" data-buy-btn><?= icon('cart') ?> In den Warenkorb</button>
                <a class="btn btn-green btn-lg grow" href="#dateien" data-free-btn hidden><?= icon('download') ?> Gratis herunterladen</a>
            </div>
            <?php if ($byKind['physical']): ?>
                <p class="muted small" data-ship-note>Zzgl. Versand · Lieferadresse wird an der Kasse abgefragt.</p>
            <?php endif; ?>
        </form>
    <?php else: ?>
        <?php $free = (int)$p['price_cents'] === 0; ?>
        <div class="buybox-price <?= $free ? 'price-free' : '' ?>"><?= e(money((int)$p['price_cents'])) ?></div>
        <?php if (!$access['any'] && !$free): ?>
            <form method="post" action="<?= e(url('shop/cart')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="do" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-accent btn-block btn-lg"><?= icon('cart') ?> In den Warenkorb</button>
            </form>
            <p class="muted small">Nach Zahlungseingang werden die Downloads in deinem Konto freigeschaltet.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($pendingOrder): ?>
        <div class="flash flash-info mt">Bestellung <strong><?= e($pendingOrder['reference']) ?></strong> wartet auf Zahlungseingang. <a href="<?= e(url('account')) ?>#order-<?= (int)$pendingOrder['id'] ?>">Zahlungsinfos</a></div>
    <?php endif; ?>

    <?php if ($files): ?>
        <div class="filelist mt" id="dateien">
            <div class="small muted"><?= $access['any'] ? 'Deine Downloads:' : 'Enthaltene Dateien:' ?></div>
            <?php foreach ($files as $f): $ok = can_download_file($access, (int)$f['id']); ?>
                <?php if ($ok): ?>
                    <a class="file-row" href="<?= e(url('download/' . $f['id'])) ?>">
                        <span class="file-ext"><?= e(strtoupper(file_ext($f['original_name']))) ?></span>
                        <span class="file-name"><?= e($f['label'] ?: $f['original_name']) ?><span class="muted small"><?= e(human_size((int)$f['size'])) ?></span></span>
                        <?= icon('download') ?>
                    </a>
                <?php else: ?>
                    <div class="file-row locked">
                        <span class="file-ext"><?= e(strtoupper(file_ext($f['original_name']))) ?></span>
                        <span class="file-name"><?= e($f['label'] ?: $f['original_name']) ?><span class="muted small"><?= e(human_size((int)$f['size'])) ?></span></span>
                        <?= icon('lock') ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!user() && ($hasFreeDownload || (!$variants && (int)$p['price_cents'] === 0))): ?>
                <p class="muted small">Gratis-Downloads funktionieren auch ohne Konto.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
