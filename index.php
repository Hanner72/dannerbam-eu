<?php
require __DIR__ . '/app/bootstrap.php';

// Pretty-URLs: /forum/t/5 → r=forum/t/5 (per .htaccess RewriteRule gesetzt)
$route = current_route();
$parts = $route === '' ? [] : explode('/', $route);
$section = $parts[0] ?? 'home';

$map = [
    'home'     => 'home',
    'videos'   => 'videos',
    'shop'     => 'shop',
    'download' => 'shop',
    'preview'  => 'shop',
    'forum'    => 'forum',
    'login'    => 'account',
    'register' => 'account',
    'logout'   => 'account',
    'account'  => 'account',
    'page'     => 'pages',
    'admin'    => 'admin',
];

if (!isset($map[$section]) || !preg_match('/^[a-z]+$/', $section)) not_found();

try {
    require APP . '/controllers/' . $map[$section] . '.php';
} catch (Throwable $e) {
    error_log($e);
    http_response_code(500);
    view('error', [
        'title'   => 'Fehler',
        'code'    => 500,
        'message' => config('debug') ? $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() : 'Da ist etwas schiefgelaufen.',
    ]);
}
