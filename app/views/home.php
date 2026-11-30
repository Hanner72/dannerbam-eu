<?php
$latest = $videos[0] ?? null;
$more = array_slice($videos, 1, 6);
$heroImg = setting('hero_image');
?>
<section class="hero">
    <div class="wrap hero-inner">
        <div class="hero-text">
            <span class="eyebrow"><span class="live-dot"></span> <?= e(setting('site_name', 'dannerbam_tv')) ?></span>
            <?php
            // Letzte Zeile in Logo-Grün hervorheben
            $heroLines = preg_split('/\R/', trim((string)setting('hero_title', "Drucken. Bauen.\nProgrammieren.")));
            $heroLast = array_pop($heroLines);
            ?>
            <h1 class="hero-title"><?php foreach ($heroLines as $hl) echo e($hl) . '<br>'; ?><span class="hl"><?= e($heroLast) ?></span></h1>
            <p class="hero-lead"><?= e(setting('hero_text', 'Videos, 3D-Druck-Konstruktionen und Software aus meiner Werkstatt – zum Anschauen, Nachbauen und Mitreden.')) ?></p>
            <div class="hero-cta">
                <?php if (setting('youtube_url')): ?>
                    <a class="btn btn-accent btn-lg" href="<?= e(setting('youtube_url')) ?>" target="_blank" rel="noopener"><?= icon('youtube') ?> Kanal abonnieren</a>
                <?php endif; ?>
                <a class="btn btn-green btn-lg" href="<?= e(url('shop')) ?>"><?= icon('cube') ?> Downloads</a>
            </div>
        </div>
        <div class="hero-visual">
            <?php if ($latest): ?>
                <div class="hero-video card-glow">
                    <?php partial('partials/yt_embed', ['v' => $latest, 'big' => true]); ?>
                    <div class="hero-video-meta">
                        <span class="badge badge-accent">Neuestes Video</span>
                        <strong><?= e($latest['title']) ?></strong>
                    </div>
                </div>
            <?php elseif ($heroImg): ?>
                <img src="<?= e(media_url($heroImg)) ?>" alt="" class="hero-img card-glow">
            <?php else: ?>
                <div class="hero-logo"><img src="<?= e(logo_url(640)) ?>" alt="<?= e(setting('site_name', 'dannerbam_tv')) ?>"></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($more): ?>
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Neue Videos</h2>
            <a href="<?= e(url('videos')) ?>" class="link-arrow">Alle Videos <?= icon('arrow-right') ?></a>
        </div>
        <div class="grid grid-3">
            <?php foreach ($more as $v) partial('partials/video_card', ['v' => $v]); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Aus der Werkstatt</h2>
            <a href="<?= e(url('shop')) ?>" class="link-arrow">Zum Shop <?= icon('arrow-right') ?></a>
        </div>
        <div class="grid grid-4">
            <?php foreach ($featured as $p) partial('partials/product_card', ['p' => $p]); ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="wrap split">
        <div>
            <div class="section-head">
                <h2>Aktuell im Forum</h2>
                <a href="<?= e(url('forum')) ?>" class="link-arrow">Forum <?= icon('arrow-right') ?></a>
            </div>
            <?php if ($threads): ?>
            <div class="list-card">
                <?php foreach ($threads as $t): ?>
                    <a class="list-row" href="<?= e(url('forum/t/' . $t['id'])) ?>">
                        <span class="list-icon"><?= icon('chat') ?></span>
                        <span class="list-main">
                            <strong><?= e($t['title']) ?></strong>
                            <span class="muted small"><?= e($t['cat_title']) ?> · <?= (int)$t['reply_count'] ?> Antworten · <?= e(time_ago($t['last_post_at'])) ?><?= $t['last_user'] ? ' von ' . e($t['last_user']) : '' ?></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="empty">Noch keine Diskussionen – <a href="<?= e(url('forum')) ?>">starte die erste!</a></div>
            <?php endif; ?>
        </div>

        <div>
            <div class="section-head">
                <h2>Instagram</h2>
                <?php if (setting('instagram_url')): ?>
                    <a href="<?= e(setting('instagram_url')) ?>" target="_blank" rel="noopener" class="link-arrow">@<?= e(setting('instagram_handle', 'dannerbam_tv')) ?> <?= icon('external') ?></a>
                <?php endif; ?>
            </div>
            <?php if ($insta): ?>
                <div class="insta-grid" data-consent-group="instagram">
                    <?php foreach (array_slice($insta, 0, 4) as $postUrl): ?>
                        <div class="insta-item consent-box" data-consent="instagram" data-insta="<?= e($postUrl) ?>">
                            <div class="consent-inner">
                                <?= icon('instagram', 'ico-xl') ?>
                                <p class="small">Beitrag von Instagram laden?<br><span class="muted">Dabei werden Daten an Meta übertragen.</span></p>
                                <button class="btn btn-sm btn-ghost" data-consent-accept="instagram">Laden</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <a class="insta-cta" href="<?= e(setting('instagram_url', '#')) ?>" target="_blank" rel="noopener">
                    <?= icon('instagram', 'ico-xl') ?>
                    <span><strong>Folge mir auf Instagram</strong><br><span class="muted small">Werkstatt-Einblicke, Drucke &amp; Behind the Scenes</span></span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>
