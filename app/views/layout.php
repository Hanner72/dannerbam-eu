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
    <meta name="theme-color" content="#080808">
    <meta property="og:image" content="<?= e(full_base_url()) ?>/assets/img/logo-640.png">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('assets/img/favicon-32.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/img/apple-touch-icon.png')) ?>">
    <link rel="preload" href="<?= e(base_url()) ?>/assets/fonts/audiowide-latin-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
    <?php if ($accent && preg_match('/^#[0-9a-f]{6}$/i', $accent) && strtolower($accent) !== '#000000'): ?>
    <style>:root{--accent:<?= $accent ?>}</style>
    <?php endif; ?>
    <script>window.APP = {base: <?= json_encode(base_url()) ?>, csrf: <?= json_encode(csrf_token()) ?>};</script>
</head>
<body class="sec-<?= e($sec) ?>">
<div class="bg-grid" aria-hidden="true"></div>

<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= e(url()) ?>">
            <img src="<?= e(logo_url(96)) ?>" alt="<?= e($siteName) ?> Logo" class="brand-logo" width="54" height="46">
            <span class="brand-name"><?= brand_html($siteName) ?></span>
        </a>

        <button class="nav-toggle" aria-label="Menü" aria-expanded="false" data-nav-toggle><?= icon('menu') ?></button>

        <nav class="mainnav" data-nav>
            <?php foreach ($nav as $key => [$r, $label]): ?>
                <a href="<?= e(url($r)) ?>" class="<?= $sec === $key ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php $cc = cart_count(); ?>
            <a href="<?= e(url('shop/cart')) ?>" class="nav-cart <?= current_route() === 'shop/cart' ? 'active' : '' ?>" aria-label="Warenkorb"><?= icon('cart') ?><?php if ($cc): ?><span class="cart-badge"><?= $cc ?></span><?php endif; ?><span class="nav-cart-label">Warenkorb</span></a>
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
                <a href="<?= e(url('register')) ?>" class="btn btn-sm btn-green">Mitmachen</a>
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
            <img src="<?= e(logo_url(240)) ?>" alt="" class="footer-logo" loading="lazy">
            <div class="brand brand-footer"><span class="brand-name"><?= brand_html($siteName) ?></span></div>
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
<?php if (!empty($needsViewer) || !empty($needsScad)): ?>
<script type="importmap">
{ "imports": {
    "three": "<?= e(base_url()) ?>/assets/vendor/three/build/three.module.js",
    "three/addons/": "<?= e(base_url()) ?>/assets/vendor/three/examples/jsm/"
} }
</script>
<?php if (!empty($needsViewer)): ?><script type="module" src="<?= e(asset('assets/js/viewer.js')) ?>"></script><?php endif; ?>
<?php if (!empty($needsScad)): ?><script type="module" src="<?= e(asset('assets/js/scad.js')) ?>"></script><?php endif; ?>
<?php endif; ?>
</body>
</html>
