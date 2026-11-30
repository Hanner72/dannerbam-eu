<?php
/**
 * GitHub-Webhook: automatisches Update bei jedem Push auf den Update-Branch.
 *
 * Einrichtung (GitHub → Repo → Settings → Webhooks → Add webhook):
 *   Payload URL:  https://dannerbam.eu/webhook.php
 *   Content type: application/json
 *   Secret:       derselbe Wert wie 'webhook_secret' in config.php
 *   Events:       Just the push event
 *
 * Ist kein webhook_secret gesetzt, ist der Webhook deaktiviert.
 */
require __DIR__ . '/app/bootstrap.php';
require APP . '/updater.php';

header('Content-Type: application/json');
$secret = (string)config('update.webhook_secret', '');
if ($secret === '') {
    http_response_code(404);
    exit('{"error":"webhook disabled"}');
}

$payload = (string)file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
if (!hash_equals('sha256=' . hash_hmac('sha256', $payload, $secret), $sig)) {
    http_response_code(403);
    exit('{"error":"invalid signature"}');
}

$event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';
if ($event === 'ping') exit('{"ok":"pong"}');
if ($event !== 'push') exit('{"ok":"ignored event"}');

$data = json_decode($payload, true) ?: [];
if (($data['ref'] ?? '') !== 'refs/heads/' . config('update.branch', 'main')) exit('{"ok":"other branch"}');

// Antwort sofort senden, Update danach im Hintergrund weiterlaufen lassen
ignore_user_abort(true);
set_time_limit(300);
echo '{"ok":"update started"}';
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
} else {
    header('Connection: close');
    header('Content-Length: ' . ob_get_length());
    @ob_end_flush();
    flush();
}

// GitHub-raw-Caches brauchen u.U. ein paar Sekunden
sleep(5);
$res = updater_run();
@file_put_contents(STORAGE . '/logs/webhook.log', date('c') . ' ' . json_encode($res, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
// Migrationen sofort ausführen (neue db.php ist noch nicht geladen → per HTTP-Aufruf triggern)
if ($res['success']) http_get(full_base_url() . '/', 15);
