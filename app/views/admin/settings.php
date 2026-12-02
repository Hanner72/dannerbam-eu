<?php $v = fn($k, $d = '') => e($s[$k] ?? $d); ?>
<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <h1>Einstellungen</h1>
    <form class="form" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="card pad-l">
            <h2 class="h3">Allgemein</h2>
            <div class="form-grid">
                <label class="field"><span>Seitenname</span><input name="site_name" value="<?= $v('site_name', 'dannerbam_tv') ?>"></label>
                <label class="field"><span>Untertitel / Beschreibung</span><input name="site_tagline" value="<?= $v('site_tagline') ?>" placeholder="3D-Druck, Software & Maker-Projekte"></label>
                <label class="field"><span>Hero-Überschrift <span class="muted">(Zeilenumbruch erlaubt)</span></span><textarea name="hero_title" rows="2" placeholder="Drucken. Bauen.&#10;Programmieren."><?= $v('hero_title') ?></textarea></label>
                <label class="field"><span>Hero-Text</span><textarea name="hero_text" rows="2"><?= $v('hero_text') ?></textarea></label>
                <label class="field"><span>Akzentfarbe</span><input type="color" name="accent_color" value="<?= e(($s['accent_color'] ?? '') ?: '#ff6700') ?>"> <small class="muted">Standard: Logo-Orange #ff6700</small></label>
                <label class="field"><span>Admin-E-Mail <span class="muted">(Benachrichtigungen)</span></span><input type="email" name="admin_email" value="<?= $v('admin_email') ?>"></label>
                <label class="field"><span>Absender-Adresse</span><input type="email" name="mail_from" value="<?= $v('mail_from') ?>" placeholder="noreply@dannerbam.eu"></label>
                <label class="check"><input type="checkbox" name="registration_open" value="1" <?= ($s['registration_open'] ?? '1') === '1' ? 'checked' : '' ?>> Registrierung offen</label>
            </div>
            <div class="form-grid mt">
                <div class="field"><span>Eigenes Logo <span class="muted">(leer = mitgeliefertes dannerbam-Logo)</span></span>
                    <?php if (!empty($s['logo'])): ?><div class="img-prev"><img src="<?= e(media_url($s['logo'])) ?>" alt=""><label class="check"><input type="checkbox" name="remove_logo" value="1"> entfernen</label></div><?php endif; ?>
                    <input type="file" name="logo" accept="image/*">
                </div>
                <div class="field"><span>Hero-Bild <span class="muted">(falls keine Videos)</span></span>
                    <?php if (!empty($s['hero_image'])): ?><div class="img-prev"><img src="<?= e(media_url($s['hero_image'])) ?>" alt=""><label class="check"><input type="checkbox" name="remove_hero_image" value="1"> entfernen</label></div><?php endif; ?>
                    <input type="file" name="hero_image" accept="image/*">
                </div>
            </div>
        </div>

        <div class="card pad-l mt">
            <h2 class="h3">YouTube &amp; Instagram</h2>
            <div class="form-grid">
                <label class="field"><span>YouTube-Kanal-ID <span class="muted">(beginnt mit UC…)</span></span><input name="youtube_channel_id" value="<?= $v('youtube_channel_id') ?>" placeholder="UCxxxxxxxxxxxxxxxxxxxxxx" pattern="UC[\w\-]{22}">
                    <small class="muted">Zu finden unter YouTube Studio → Einstellungen → Kanal → Erweitert. Videos werden per RSS geladen (kein API-Key nötig) und 1 h gecacht.</small></label>
                <label class="field"><span>YouTube-Kanal-URL</span><input type="url" name="youtube_url" value="<?= $v('youtube_url') ?>" placeholder="https://www.youtube.com/@dannerbam_tv"></label>
                <label class="field"><span>Instagram-URL</span><input type="url" name="instagram_url" value="<?= $v('instagram_url') ?>" placeholder="https://www.instagram.com/dannerbam_tv/"></label>
                <label class="field"><span>Instagram-Name</span><input name="instagram_handle" value="<?= $v('instagram_handle', 'dannerbam_tv') ?>"></label>
            </div>
            <label class="field"><span>Instagram-Beiträge auf der Startseite <span class="muted">(ein Beitrags-Link pro Zeile, max. 4 werden gezeigt)</span></span>
                <textarea name="instagram_posts" rows="4" placeholder="https://www.instagram.com/p/XXXXXXXXX/"><?= $v('instagram_posts') ?></textarea>
                <small class="muted">Werden DSGVO-konform erst nach Klick geladen.</small></label>
        </div>

        <div class="card pad-l mt">
            <h2 class="h3">Weitere Links</h2>
            <div class="form-grid">
                <?php foreach (['tiktok_url' => 'TikTok', 'github_url' => 'GitHub', 'discord_url' => 'Discord', 'printables_url' => 'Printables', 'thingiverse_url' => 'Thingiverse'] as $k => $l): ?>
                    <label class="field"><span><?= $l ?></span><input type="url" name="<?= $k ?>" value="<?= $v($k) ?>"></label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card pad-l mt">
            <h2 class="h3">Zahlung (Shop)</h2>
            <label class="field"><span>Zahlungsinformationen <span class="muted">(Markdown – wird Käufern bei offener Bestellung angezeigt)</span></span>
                <textarea name="payment_info" rows="4" placeholder="**Empfänger:** Max Mustermann&#10;**IBAN:** AT00 0000 0000 0000 0000"><?= $v('payment_info') ?></textarea></label>
            <label class="field"><span>PayPal.me-Link <span class="muted">(optional)</span></span><input type="url" name="paypal_me" value="<?= $v('paypal_me') ?>" placeholder="https://paypal.me/deinname"></label>
            <h2 class="h3 mt">Versand (gedruckte Teile)</h2>
            <label class="field"><span>Versandarten <span class="muted">(eine pro Zeile: „Name | Preis“ – „Selbstabholung | 0“ fragt keine Adresse ab)</span></span>
                <textarea name="shipping_methods" rows="4" placeholder="Österreich | 4,90&#10;Deutschland &amp; EU | 9,90&#10;Selbstabholung | 0"><?= $v('shipping_methods', DEFAULT_SHIPPING_METHODS) ?></textarea></label>
            <label class="field"><span>Versandkostenfrei ab € <span class="muted">(leer = nie)</span></span><input name="free_shipping_from" inputmode="decimal" value="<?= $v('free_shipping_from') ?>" placeholder="50"></label>
        </div>

        <div class="form-actions sticky-actions"><button class="btn btn-accent">Speichern</button></div>
    </form>
</div>
</div></section>
