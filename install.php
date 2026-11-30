<?php
/**
 * Erstinstallation: legt config.php, Verzeichnisse, Datenbank und Admin-Konto an.
 * Sobald config.php existiert, ist dieser Installer gesperrt.
 */
declare(strict_types=1);
define('INSTALLING', true);

$root = __DIR__;
if (is_file($root . '/config.php')) {
    http_response_code(403);
    exit('Bereits installiert. (Zum Neu-Installieren config.php löschen.)');
}

$checks = [
    ['PHP ≥ 8.1 (aktuell ' . PHP_VERSION . ')', version_compare(PHP_VERSION, '8.1', '>=')],
    ['PDO SQLite', extension_loaded('pdo_sqlite')],
    ['mbstring', extension_loaded('mbstring')],
    ['ZipArchive (für Updates)', class_exists('ZipArchive')],
    ['cURL oder allow_url_fopen (für Updates/YouTube)', function_exists('curl_init') || (bool)ini_get('allow_url_fopen')],
    ['Verzeichnis beschreibbar', is_writable($root)],
];
$allOk = !in_array(false, array_column($checks, 1), true);
$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $allOk) {
    $user = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $site = trim((string)($_POST['site_name'] ?? 'dannerbam_tv'));
    if (!preg_match('/^[\p{L}\p{N}_.\-]{3,24}$/u', $user)) $errors[] = 'Benutzername: 3–24 Zeichen.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Ungültige E-Mail.';
    if (strlen($pw) < 10) $errors[] = 'Admin-Passwort: mindestens 10 Zeichen.';

    if (!$errors) {
        // Verzeichnisse + Schutz
        foreach (['storage', 'storage/db', 'storage/files', 'storage/cache', 'storage/logs', 'storage/backups', 'storage/tmp', 'media'] as $d) {
            if (!is_dir("$root/$d")) mkdir("$root/$d", 0775, true);
        }

        $config = [
            'base_url'    => null,
            'pretty_urls' => !empty($_POST['pretty_urls']),
            'db_file'     => 'site-' . bin2hex(random_bytes(8)) . '.sqlite',
            'secret'      => bin2hex(random_bytes(32)),
            'update'      => [
                'owner' => 'Hanner72', 'repo' => 'dannerbam-eu', 'branch' => 'main', 'token' => '',
                'webhook_secret' => bin2hex(random_bytes(20)),
            ],
            'debug'       => false,
        ];
        $php = "<?php\n// Automatisch erzeugt von install.php am " . date('Y-m-d H:i') . " – wird bei Updates nicht überschrieben.\nreturn " . var_export($config, true) . ";\n";
        file_put_contents($root . '/config.php', $php);
        @chmod($root . '/config.php', 0640);

        require $root . '/app/bootstrap.php';
        q('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)', [$user, $email, password_hash($pw, PASSWORD_DEFAULT), 'admin']);
        setting_set('site_name', $site);
        setting_set('admin_email', $email);
        setting_set('instagram_handle', 'dannerbam_tv');
        setting_set('instagram_url', 'https://www.instagram.com/dannerbam_tv/');
        setting_set('youtube_url', 'https://www.youtube.com/@dannerbam_tv');

        // Manifest der installierten Dateien (damit der Updater später entfernte Dateien aufräumen kann)
        require APP . '/updater.php';
        file_put_contents(STORAGE . '/manifest.json', json_encode(updater_list_files(ROOT)));

        login_user(q_one('SELECT * FROM users WHERE username = ?', [$user]));
        $done = true;
        $webhookSecret = $config['update']['webhook_secret'];
    }
}
?><!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation · dannerbam.eu</title>
<link rel="stylesheet" href="assets/css/style.css">
</head><body>
<div class="bg-grid"></div>
<main class="main"><section class="section"><div class="wrap wrap-xs">
<div class="card pad-l form">
<?php if ($done): ?>
    <h1>✅ Installiert!</h1>
    <p>Die Seite ist eingerichtet und du bist als Admin angemeldet.</p>
    <p class="small muted">Webhook-Secret für automatische Updates (GitHub → Settings → Webhooks, URL <code>…/webhook.php</code>) – steht auch in <code>config.php</code>:</p>
    <p><code style="word-break:break-all"><?= htmlspecialchars($webhookSecret) ?></code></p>
    <p class="small muted">Tipp: <code>install.php</code> ist jetzt gesperrt und kann gelöscht werden.</p>
    <a class="btn btn-accent btn-block" href="index.php?r=admin/settings">Weiter zu den Einstellungen →</a>
<?php else: ?>
    <h1>Installation</h1>
    <ul class="checklist">
        <?php foreach ($checks as [$label, $ok]): ?><li class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?> <?= htmlspecialchars($label) ?></li><?php endforeach; ?>
    </ul>
    <?php if ($errors): ?><div class="flash flash-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div><?php endif; ?>
    <?php if ($allOk): ?>
    <form method="post">
        <label class="field"><span>Seitenname</span><input name="site_name" value="<?= htmlspecialchars($_POST['site_name'] ?? 'dannerbam_tv') ?>"></label>
        <label class="field"><span>Admin-Benutzername</span><input name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required></label>
        <label class="field"><span>Admin-E-Mail</span><input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required></label>
        <label class="field"><span>Admin-Passwort (min. 10 Zeichen)</span><input type="password" name="password" minlength="10" required></label>
        <label class="check"><input type="checkbox" name="pretty_urls" value="1"> Schöne URLs (/forum statt index.php?r=forum) – nur wenn mod_rewrite verfügbar</label>
        <button class="btn btn-accent btn-block">Installieren</button>
    </form>
    <?php else: ?>
        <div class="flash flash-error">Bitte zuerst die fehlenden Voraussetzungen beim Hoster aktivieren.</div>
    <?php endif; ?>
<?php endif; ?>
</div>
</div></section></main>
</body></html>
