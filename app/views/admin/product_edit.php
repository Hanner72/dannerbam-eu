<?php $pv = fn($k, $d = '') => e($p[$k] ?? $d); $id = (int)($p['id'] ?? 0); ?>
<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <div class="head-row">
        <h1><?= e($title) ?></h1>
        <?php if ($id): ?><a class="btn btn-ghost" href="<?= e(url('shop/' . $p['slug'])) ?>" target="_blank"><?= icon('eye') ?> Ansehen</a><?php endif; ?>
    </div>
    <?php partial('partials/errors', ['errors' => $errors]); ?>

    <form class="form" method="post" enctype="multipart/form-data" id="productForm">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="save">
        <div class="card pad-l">
            <div class="form-grid">
                <label class="field"><span>Titel *</span><input name="title" value="<?= $pv('title') ?>" required></label>
                <label class="field"><span>URL-Kürzel <span class="muted">(leer = automatisch)</span></span><input name="slug" value="<?= $pv('slug') ?>"></label>
                <label class="field"><span>Typ</span><select name="type"><?php foreach (product_types() as $k => $l): ?><option value="<?= $k ?>" <?= ($p['type'] ?? '3d') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
                <label class="field"><span>Preis in € <span class="muted">(0 = gratis · nur ohne Varianten)</span></span><input name="price" inputmode="decimal" value="<?= e(number_format(($p['price_cents'] ?? 0) / 100, 2, ',', '')) ?>"></label>
                <label class="field"><span>Version</span><input name="version" value="<?= $pv('version') ?>" placeholder="1.0"></label>
                <label class="field"><span>Lizenz</span><input name="license" value="<?= $pv('license') ?>" placeholder="CC BY-NC 4.0" list="licenses"></label>
                <label class="field"><span>Tags <span class="muted">(kommagetrennt)</span></span><input name="tags" value="<?= $pv('tags') ?>" placeholder="halter, werkstatt, pla"></label>
                <label class="field"><span>YouTube-Video <span class="muted">(URL oder ID)</span></span><input name="youtube" value="<?= $pv('youtube_id') ?>"></label>
            </div>
            <datalist id="licenses"><option>CC BY 4.0</option><option>CC BY-NC 4.0</option><option>CC BY-NC-SA 4.0</option><option>MIT</option><option>GPL-3.0</option><option>Proprietär – nur private Nutzung</option></datalist>
            <label class="field"><span>Kurzbeschreibung</span><input name="summary" value="<?= $pv('summary') ?>" maxlength="250"></label>
            <div class="field"><span>Beschreibung</span><?php partial('partials/editor', ['name' => 'description', 'value' => $p['description'] ?? '', 'rows' => 12]); ?></div>
            <div class="checks">
                <label class="check"><input type="checkbox" name="published" value="1" <?= !empty($p['published']) ? 'checked' : '' ?>> Veröffentlicht</label>
                <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($p['featured']) ? 'checked' : '' ?>> Hervorgehoben (Startseite)</label>
            </div>
        </div>

        <?php partial('admin/_variants', ['variants' => $variants, 'variantFiles' => $variantFiles, 'files' => $files]); ?>

        <div class="card pad-l mt" id="images">
            <h2 class="h3">Bilder</h2>
            <div class="form-grid">
                <div class="field"><span>Titelbild</span>
                    <?php if (!empty($p['cover_image'])): ?><div class="img-prev"><img src="<?= e(media_url($p['cover_image'])) ?>" alt=""></div><?php endif; ?>
                    <input type="file" name="cover" accept="image/*">
                </div>
                <div class="field"><span>Weitere Bilder <span class="muted">(Mehrfachauswahl)</span></span><input type="file" name="images[]" accept="image/*" multiple></div>
            </div>
            <?php $models = array_values(array_filter($files ?? [], fn($f) => in_array(file_ext($f['original_name']), viewer_exts(), true))); $dv = (string)($p['default_view'] ?? ''); ?>
            <label class="field mt"><span>Standardansicht auf der Produktseite</span>
                <select name="default_view">
                    <option value="">Automatisch (3D-Modell, falls vorhanden – sonst Bild)</option>
                    <option value="image" <?= $dv === 'image' ? 'selected' : '' ?>>Bild (3D-Ansicht per Umschalter)</option>
                    <?php if (count(array_filter($models, fn($f) => !str_ends_with(strtolower($f['original_name']), '.scad.glb'))) > 1): ?><option value="all" <?= $dv === 'all' ? 'selected' : '' ?>>3D: alle Teile zusammen</option><?php endif; ?>
                    <?php foreach ($models as $f): ?><option value="<?= (int)$f['id'] ?>" <?= $dv === (string)$f['id'] ? 'selected' : '' ?>>3D: <?= e($f['label'] ?: $f['original_name']) ?></option><?php endforeach; ?>
                </select>
                <small class="muted">Besucher sehen im 3D-Viewer nur Dateien, die als <em>Vorschau</em> markiert sind (oder die sie gekauft haben bzw. bei Gratisprodukten alle).</small>
            </label>
            <?php if ($images): ?>
                <div class="thumbs">
                    <?php foreach ($images as $img): ?>
                        <div class="thumb"><img src="<?= e(media_url($img['stored_name'])) ?>" alt="">
                            <button class="thumb-x" form="f-delimg-<?= (int)$img['id'] ?>" title="Entfernen">×</button></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card pad-l mt" id="files">
            <h2 class="h3">Dateien</h2>
            <p class="muted small">Download-Dateien (ZIP, STL, 3MF, STEP, EXE …). Große Dateien werden automatisch in Teilstücken hochgeladen – es gibt keine Größenbeschränkung durch den Server (Bilder: max. <b><?= e(human_size(max_upload_bytes())) ?></b> pro Speichern).
                <br><b>3D-Viewer:</b> STL/OBJ/3MF/GLB-Dateien werden angezeigt. Bei <b>.scad</b>-Dateien erzeugt „3D erzeugen“ eine Vorschau (Standard-Parameter der Datei, mit Farben aus <code>color()</code>). Dateien als <em>Vorschau</em> markieren = öffentlich sichtbar im Viewer (auch bei Bezahlprodukten), aber nicht in der Download-Liste. Bei Gratisprodukten werden alle 3D-Dateien automatisch im Viewer gezeigt.</p>
            <?php if ($files): ?>
                <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Bezeichnung</th><th>Datei</th><th>Größe</th><th>Reihenf.</th><th>Vorschau</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($files as $f): $is3d = in_array(file_ext($f['original_name']), viewer_exts(), true); ?>
                        <tr>
                            <td><input name="file_label[<?= (int)$f['id'] ?>]" value="<?= e($f['label']) ?>"></td>
                            <td class="small"><a href="<?= e(url('download/' . $f['id'])) ?>"><?= e($f['original_name']) ?></a></td>
                            <td class="small nowrap"><?= e(human_size((int)$f['size'])) ?></td>
                            <td><input name="file_sort[<?= (int)$f['id'] ?>]" value="<?= (int)$f['sort'] ?>" type="number" class="input-xs"></td>
                            <td><?php if (is_scad_preview($f)): ?><span class="badge" title="Aus der SCAD erzeugt – immer öffentliche 3D-Vorschau, nie Download">✓ Vorschau (SCAD)</span>
                                <?php elseif ($is3d): ?><button class="btn btn-xs <?= $f['is_preview'] ? 'btn-accent' : 'btn-ghost' ?>" form="f-prev-<?= (int)$f['id'] ?>"><?= $f['is_preview'] ? '✓ Vorschau' : 'Vorschau' ?></button>
                                <?php elseif (file_ext($f['original_name']) === 'scad'): $hasScad = true; ?><button type="button" class="btn btn-xs btn-ghost" data-scad-render data-file-id="<?= (int)$f['id'] ?>" data-src="<?= e(url('preview/' . $f['id'])) ?>" data-name="<?= e($f['original_name']) ?>" data-chunk-url="<?= e(url('admin/upload-chunk')) ?>" title="Rendert die SCAD mit ihren Standard-Parametern und legt eine öffentliche 3D-Vorschau (GLB) an"><?= icon('cube') ?> 3D erzeugen</button>
                                <?php else: ?><span class="muted">–</span><?php endif; ?></td>
                            <td><button class="btn btn-xs btn-ghost btn-danger-text" form="f-delfile-<?= (int)$f['id'] ?>" data-confirm-btn="Datei löschen?"><?= icon('trash') ?></button></td>
                        </tr>
                        <?php if (file_ext($f['original_name']) === 'scad'): ?><tr class="scad-status-row"><td colspan="6"><div class="small" data-scad-status="<?= (int)$f['id'] ?>" hidden></div></td></tr><?php endif; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
            <div class="dropzone mt" data-dropzone data-max-upload="<?= (int)max_upload_bytes() ?>">
                <?= icon('download', 'ico-xl') ?>
                <p>Dateien hierher ziehen oder <label class="link">auswählen<input type="file" name="files[]" multiple hidden data-dropzone-input></label></p>
                <div class="dropzone-list muted small" data-dropzone-list></div>
                <label class="check small"><input type="checkbox" name="files_are_preview" value="1"> Neue Dateien als Viewer-Vorschau markieren</label>
            </div>
            <div class="upload-progress" data-upload-progress hidden><div class="bar"><span></span></div><span class="small muted" data-upload-text></span></div>
        </div>

        <div class="form-actions sticky-actions">
            <button class="btn btn-accent"><?= icon('check') ?> Speichern</button>
            <a class="btn btn-ghost" href="<?= e(url('admin/products')) ?>">Zurück</a>
            <?php if ($id): ?><button class="btn btn-ghost btn-danger-text push-right" form="f-delete" data-confirm-btn="Produkt inkl. aller Dateien endgültig löschen?"><?= icon('trash') ?> Löschen</button><?php endif; ?>
        </div>
    </form>

    <?php if ($id): ?>
        <form id="f-delete" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete"></form>
        <?php foreach ($files as $f): ?>
            <form id="f-delfile-<?= (int)$f['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete_file"><input type="hidden" name="file_id" value="<?= (int)$f['id'] ?>"></form>
            <form id="f-prev-<?= (int)$f['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="toggle_preview"><input type="hidden" name="file_id" value="<?= (int)$f['id'] ?>"></form>
        <?php endforeach; ?>
        <?php foreach ($images as $img): ?>
            <form id="f-delimg-<?= (int)$img['id'] ?>" method="post"><?= csrf_field() ?><input type="hidden" name="do" value="delete_image"><input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>"></form>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</div></section>
<?php $needsScad = !empty($hasScad); ?>
