<?php
/** Varianten-Editor im Produktformular. @var array $variants @var array $variantFiles @var array $files */
$kinds = variant_kinds();
$row = function (string $key, array $v, array $linked) use ($kinds, $files) { ?>
    <div class="variant-row <?= empty($v['active']) && isset($v['id']) ? 'inactive' : '' ?>" data-variant-row>
        <div class="variant-fields">
            <label class="field"><span>Bezeichnung</span><input name="variants[<?= e($key) ?>][label]" value="<?= e($v['label'] ?? '') ?>" placeholder="z.B. Größe M / 120 mm / PLA schwarz"></label>
            <label class="field"><span>Art</span>
                <select name="variants[<?= e($key) ?>][kind]" data-variant-kind>
                    <?php foreach ($kinds as $k => $l): ?><option value="<?= $k ?>" <?= ($v['kind'] ?? 'download') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Preis €</span><input name="variants[<?= e($key) ?>][price]" inputmode="decimal" value="<?= isset($v['price_cents']) ? e(number_format($v['price_cents'] / 100, 2, ',', '')) : '' ?>" placeholder="0,00"></label>
            <label class="field" data-stock-field><span>Lager <span class="muted">(leer = ∞)</span></span><input name="variants[<?= e($key) ?>][stock]" type="number" min="0" value="<?= isset($v['stock']) ? (int)$v['stock'] : '' ?>"></label>
            <label class="field"><span>Reihenf.</span><input name="variants[<?= e($key) ?>][sort]" type="number" class="input-xs" value="<?= (int)($v['sort'] ?? 0) ?>"></label>
        </div>
        <label class="field variant-desc"><span>Kurzbeschreibung <span class="muted">(optional, wird bei der Auswahl angezeigt)</span></span><input name="variants[<?= e($key) ?>][description]" value="<?= e($v['description'] ?? '') ?>" maxlength="300" placeholder="z.B. ca. 120 × 40 mm, PLA, inkl. Schrauben"></label>
        <div class="variant-extra">
            <div class="variant-files" data-files-field>
                <?php if ($files): ?>
                    <span class="small muted">Schaltet frei (nichts angehakt = alle Dateien):</span>
                    <?php foreach ($files as $f): if ($f['is_preview']) continue; ?>
                        <label class="check small"><input type="checkbox" name="variants[<?= e($key) ?>][files][]" value="<?= (int)$f['id'] ?>" <?= in_array((int)$f['id'], $linked, true) ? 'checked' : '' ?>> <?= e($f['label'] ?: $f['original_name']) ?></label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="small muted">Schaltet alle Dateien frei (Dateien unten hochladen, dann hier einzeln zuordnen).</span>
                <?php endif; ?>
            </div>
            <div class="variant-flags">
                <label class="check small"><input type="checkbox" name="variants[<?= e($key) ?>][active]" value="1" <?= !isset($v['id']) || !empty($v['active']) ? 'checked' : '' ?>> aktiv</label>
                <?php if (isset($v['id'])): ?><label class="check small btn-danger-text"><input type="checkbox" name="variants[<?= e($key) ?>][delete]" value="1"> löschen</label><?php endif; ?>
            </div>
        </div>
    </div>
<?php };
?>
<div class="card pad-l mt" id="variants">
    <h2 class="h3">Varianten &amp; Optionen</h2>
    <p class="muted small">Für verschiedene Größen und für „nur 3D-Dateien“ vs. „fertig gedrucktes Teil“. Jede Variante hat ihren eigenen Preis.
        Sind Varianten angelegt, gilt der Produktpreis oben nicht mehr.
        <br><b>Download</b>-Varianten schalten Dateien frei (mit 0 € sind sie gratis). <b>Gedrucktes Teil</b> wird versendet – Lieferadresse und Versand fragt die Kasse ab.</p>
    <div class="variant-list" data-variant-list>
        <?php foreach ($variants as $v) $row((string)$v['id'], $v, $variantFiles[$v['id']] ?? []); ?>
        <?php $row('n1', [], []); ?>
    </div>
    <template data-variant-template><?php $row('__KEY__', [], []); ?></template>
    <button type="button" class="btn btn-ghost btn-sm" data-variant-add>+ Weitere Variante</button>
    <div class="variant-presets small muted mt">
        Schnellstart:
        <button type="button" class="btn btn-xs btn-ghost" data-variant-preset="dl-print">Download + Gedruckt</button>
        <button type="button" class="btn btn-xs btn-ghost" data-variant-preset="sizes">Größen S / M / L (Download + Gedruckt)</button>
    </div>
</div>
