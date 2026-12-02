<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('MEDIA', ROOT . '/media');

if (!is_file(ROOT . '/config.php')) {
    // Noch nicht installiert → Installer
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($script !== 'install.php') {
        header('Location: install.php');
        exit;
    }
}

$GLOBALS['config'] = is_file(ROOT . '/config.php')
    ? array_replace_recursive(require ROOT . '/config.example.php', require ROOT . '/config.php')
    : require ROOT . '/config.example.php';

function config(string $key, $default = null)
{
    $val = $GLOBALS['config'];
    foreach (explode('.', $key) as $k) {
        if (!is_array($val) || !array_key_exists($k, $val)) return $default;
        $val = $val[$k];
    }
    return $val;
}

if (config('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-error.log');
date_default_timezone_set('Europe/Vienna');
mb_internal_encoding('UTF-8');

require APP . '/version.php';
require APP . '/db.php';
require APP . '/helpers.php';
require APP . '/auth.php';
require APP . '/markdown.php';
require APP . '/youtube.php';
require APP . '/shop.php';

// Session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('dbsess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

// Wartungsmodus während eines Updates (max. 10 Min., danach automatisch aufgehoben)
$__mf = STORAGE . '/maintenance.flag';
if (is_file($__mf) && (int)file_get_contents($__mf) > time() - 600 && !is_admin() && basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
    http_response_code(503);
    header('Retry-After: 60');
    exit('<!doctype html><meta charset="utf-8"><title>Wartung</title><body style="font-family:system-ui;background:#0b0d12;color:#e8eaf0;display:grid;place-items:center;height:100vh;margin:0"><div style="text-align:center"><h1>🔧 Kurze Wartung</h1><p>Die Seite wird gerade aktualisiert – gleich wieder da!</p></div>');
}
unset($__mf);
