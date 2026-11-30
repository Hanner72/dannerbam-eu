<?php
$siteName = setting('site_name', 'dannerbam_tv');
$route = current_route();
$sec = explode('/', $route)[0] ?: 'home';
$accent = setting('accent_color', '');
$u = user();
$nav = [
    'home'   => ['', 'Start'],
    'videos' => ['videos', 'Videos'],
    'shop'   => ['shop', 'Shop & Downloads'],
    'forum'  => ['forum', 'Forum'],
];
$socials = array_filter([
    'youtube'   => setting('youtube_url'),
    'instagram' => setting('instagram_url'),
    'tiktok'    => setting('tiktok_url'),
    'github'    => setting('github_url'),
    'discord'   => setting('discord_url'),
]);
?><!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ? $title . ' · ' : '') . $siteName) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? setting('site_tagline', '3D-Druck, Software & Maker-Projekte')) ?>">
    <meta property="og:title" content="<?= e($title ?? $siteName) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta name="theme-color" content="#0b0d12">
    <link rel="icon" href="<?= setting('logo') ? e(media_url(setting('logo'))) : e(base_url() . '/assets/img/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <?php if ($accent && preg_match('/^#[0-9a-f]{6}$/i', $accent)): ?>
    <style>:root{--accent:<?= $accent ?>}</style>
    <?php endif; ?>
    <script>window.APP = {base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>};</script>
</head>
<body class="sec-<?= e($sec) ?>">
<div class="bg-grid" aria-hidden="true"></div>

<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= e(url()) ?>">
            <?php if (setting('logo')): ?>
                <img src="<?= e(media_url(setting('logo'))) ?>" alt="" class="brand-logo">
            <?php else: ?>
                <span class="brand-mark"><?= icon('play') ?></span>
            <?php endif; ?>
            <span class="brand-name"><?= e($siteName) ?></span>
        </a>

        <button class="nav-toggle" aria-label="Menü" aria-expanded="false" data-nav-toggle><?= icon('menu') ?></button>

        <nav class="mainnav" data-nav>
            <?php foreach ($nav as $key => [$r, $label]): ?>
                <a href="<?= e(url($r)) ?>" class="<?= $sec === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <span class="nav-sep"></span>
            <?php if ($u): ?>
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="<?= e(url('admin')) ?>" class="<?= $sec === 'admin' ? 'active' : '' ?>"><?= icon('settings') ?> Admin</a>
                <?php endif; ?>
                <a href="<?= e(url('account')) ?>" class="nav-user <?= $sec === 'account' ? 'active' : '' ?>">
                    <span class="avatar avatar-sm" style="--h:<?= crc32($u['username']) % 360 ?>"><?= e(mb_strtoupper(mb_substr($u['username'], 0, 1))) ?></span>
                    <?= e($u['username']) ?>
                </a>
            <?php else: ?>
                <a href="<?= e(url('login')) ?>" class="<?= $sec === 'login' ? 'active' : '' ?>">Anmelden</a>
                <a href="<?= e(url('register')) ?>" class="btn btn-sm btn-accent">Mitmachen</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main">
    <?php $fl = flashes(); if ($fl): ?>
    <div class="wrap flashes">
        <?php foreach ($fl as [$type, $msg]): ?>
            <div class="flash flash-<?= e($type) ?>" role="status"><?= e($msg) ?><button class="flash-x" aria-label="Schließen" onclick="this.parentNode.remove()">×</button></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="footer">
    <div class="wrap footer-inner">
        <div>
            <div class="brand brand-footer"><span class="brand-name"><?= e($siteName) ?></span></div>
            <p class="muted small"><?= e(setting('site_tagline', '3D-Druck, Software & Maker-Projekte')) ?></p>
            <div class="socials">
                <?php foreach ($socials as $net => $link): ?>
                    <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($net)) ?>" class="social social-<?= e($net) ?>"><?= icon($net) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <nav class="footer-links">
            <a href="<?= e(url('page/about')) ?>">Über mich</a>
            <a href="<?= e(url('page/impressum')) ?>">Impressum</a>
            <a href="<?= e(url('page/datenschutz')) ?>">Datenschutz</a>
        </nav>
    </div>
    <div class="wrap footer-bottom muted small">© <?= date('Y') ?> <?= e($siteName) ?> · v<?= e(APP_VERSION) ?></div>
</footer>

<script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
<?php if (!empty($needsViewer)): ?>
<script type="importmap">
{ "imports": {
    "three": "<?= e(base_url()) ?>/assets/vendor/three/build/three.module.js",
    "three/addons/": "<?= e(base_url()) ?>/assets/vendor/three/examples/jsm/"
} }
</script>
<script type="module" src="<?= e(asset('assets/js/viewer.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
