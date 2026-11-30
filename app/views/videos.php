<section class="page-head">
    <div class="wrap">
        <h1>Videos</h1>
        <p class="muted">Alle aktuellen Uploads von <?= e(setting('site_name', 'dannerbam_tv')) ?>.</p>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap">
        <?php if ($videos): ?>
            <div class="grid grid-3">
                <?php foreach ($videos as $v) partial('partials/video_card', ['v' => $v]); ?>
            </div>
            <?php if (setting('youtube_url')): ?>
                <div class="center mt-l"><a class="btn btn-accent" href="<?= e(setting('youtube_url')) ?>" target="_blank" rel="noopener"><?= icon('youtube') ?> Mehr auf YouTube</a></div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty">
                Noch keine Videos verfügbar.
                <?php if (is_admin()): ?><br><a href="<?= e(url('admin/settings')) ?>">YouTube-Kanal-ID in den Einstellungen hinterlegen →</a><?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
