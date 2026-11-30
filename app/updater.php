<?php
/**
 * Updater: holt den aktuellen Stand des GitHub-Branches als ZIP und spielt ihn ein.
 *
 * Ablauf:  Backup (DB + Code) → Download → Entpacken → Prüfen → Wartungsmodus →
 *          Dateien kopieren → entfernte Dateien löschen → Wartungsmodus aus.
 * DB-Migrationen laufen automatisch beim nächsten Seitenaufruf (siehe app/db.php).
 *
 * Geschützt (werden nie überschrieben/gelöscht): config.php, storage/, media/
 */

const UPDATE_PROTECTED = ['config.php', 'storage', 'media', '.git'];

function updater_repo(): array
{
    return [
        'owner'  => (string)config('update.owner'),
        'repo'   => (string)config('update.repo'),
        'branch' => (string)config('update.branch', 'main'),
        'token'  => (string)config('update.token', ''),
    ];
}

function updater_http(string $url, bool $api = false): array
{
    $r = updater_repo();
    $headers = ['User-Agent: dannerbam-updater/' . APP_VERSION];
    if ($api) $headers[] = 'Accept: application/vnd.github+json';
    if ($r['token'] !== '') $headers[] = 'Authorization: Bearer ' . $r['token'];

    if (!function_exists('curl_init')) {
        if (!ini_get('allow_url_fopen')) return ['code' => 0, 'body' => '', 'error' => 'Weder cURL noch allow_url_fopen verfügbar'];
        $ctx = stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => 120, 'ignore_errors' => true, 'follow_location' => 1]]);
        $body = @file_get_contents($url, false, $ctx);
        $code = 0;
        foreach ($http_response_header ?? [] as $h) if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $code = (int)$m[1];
        return ['code' => $code, 'body' => (string)$body, 'error' => $body === false ? 'Download fehlgeschlagen' : ''];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 180,
        CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => $headers,
    ]);
    $body = curl_exec($ch);
    $res = ['code' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'body' => (string)$body, 'error' => curl_error($ch)];
    curl_close($ch);
    return $res;
}

/** Remote-Changelog holen (raw für öffentliche Repos, API für private) */
function updater_remote_changelog(): array
{
    $r = updater_repo();
    if ($r['token'] !== '') {
        $res = updater_http("https://api.github.com/repos/{$r['owner']}/{$r['repo']}/contents/docs/changelog.md?ref={$r['branch']}", true);
        if ($res['code'] === 200 && ($j = json_decode($res['body'], true)) && isset($j['content'])) {
            $res['body'] = base64_decode($j['content']);
        }
    } else {
        $res = updater_http("https://raw.githubusercontent.com/{$r['owner']}/{$r['repo']}/{$r['branch']}/docs/changelog.md?t=" . time());
    }
    return $res;
}

function updater_env_check(): array
{
    $checks = [];
    $checks[] = ['cURL / allow_url_fopen', function_exists('curl_init') || ini_get('allow_url_fopen')];
    $checks[] = ['ZipArchive', class_exists('ZipArchive')];
    $checks[] = ['Programmverzeichnis beschreibbar', is_writable(ROOT) && is_writable(APP)];
    $checks[] = ['storage/ beschreibbar', is_writable(STORAGE)];
    $checks[] = ['PHP ≥ 8.1', version_compare(PHP_VERSION, '8.1', '>=')];
    return $checks;
}

function updater_check(): array
{
    $res = updater_remote_changelog();
    if ($res['code'] !== 200 || $res['body'] === '') {
        return ['success' => false, 'error' => 'GitHub nicht erreichbar (HTTP ' . $res['code'] . ')' . ($res['error'] ? ': ' . $res['error'] : '')
            . ($res['code'] === 404 ? ' – Repository privat? Dann Token in config.php eintragen.' : '')];
    }
    $remote = parse_changelog_version($res['body']);
    $changes = [];
    if ($remote) {
        // Alle Changelog-Abschnitte, die neuer als die installierte Version sind
        $collect = false;
        foreach (explode("\n", $res['body']) as $line) {
            if (preg_match('/^##\s*\[(\d+\.\d+\.\d+)\]/', $line, $m)) {
                $collect = version_compare($m[1], APP_VERSION, '>');
                if (!$collect) break;
            }
            if ($collect) $changes[] = rtrim($line);
        }
    }
    return [
        'success'  => true,
        'local'    => APP_VERSION,
        'remote'   => $remote,
        'upToDate' => $remote === null || version_compare(APP_VERSION, $remote, '>='),
        'changes'  => md(implode("\n", $changes)),
    ];
}

function updater_backup_db(): array
{
    $dir = STORAGE . '/backups';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $file = $dir . '/db-' . date('Ymd-His') . '-v' . APP_VERSION . '.sqlite';
    try {
        db()->exec('VACUUM INTO ' . db()->quote($file));
    } catch (Throwable $e) {
        if (!@copy(db_path(), $file)) return ['success' => false, 'error' => 'DB-Backup fehlgeschlagen: ' . $e->getMessage()];
    }
    updater_prune_backups();
    return ['success' => true, 'file' => basename($file), 'log' => ['✓ Datenbank gesichert: ' . basename($file)]];
}

/** Nur die letzten 10 Backups je Typ behalten */
function updater_prune_backups(): void
{
    foreach (['db-*.sqlite', 'code-*.zip'] as $pattern) {
        $files = glob(STORAGE . '/backups/' . $pattern) ?: [];
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, 10) as $f) @unlink($f);
    }
}

/** Liste aller Programmdateien (relativ), ohne geschützte Pfade */
function updater_list_files(string $base): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
        if (updater_is_protected($rel)) continue;
        $out[] = $rel;
    }
    sort($out);
    return $out;
}

function updater_is_protected(string $rel): bool
{
    $first = explode('/', $rel)[0];
    return in_array($first, UPDATE_PROTECTED, true);
}

function updater_rrmdir(string $dir): void
{
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($dir);
}

function updater_run(): array
{
    $log = [];
    $fail = function (string $msg) use (&$log) {
        @unlink(STORAGE . '/maintenance.flag');
        return ['success' => false, 'error' => $msg, 'log' => $log];
    };
    foreach (updater_env_check() as [$label, $ok]) {
        if (!$ok) return $fail('Voraussetzung fehlt: ' . $label);
    }
    $lock = fopen(STORAGE . '/update.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return $fail('Ein anderes Update läuft gerade.');

    $r = updater_repo();
    $tmp = STORAGE . '/tmp/update-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
    @mkdir($tmp, 0775, true);

    try {
        // 1. Backups
        $b = updater_backup_db();
        if (!$b['success']) return $fail($b['error']);
        $log = array_merge($log, $b['log']);

        $codeZip = STORAGE . '/backups/code-' . date('Ymd-His') . '-v' . APP_VERSION . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($codeZip, ZipArchive::CREATE) === true) {
            foreach (updater_list_files(ROOT) as $rel) $zip->addFile(ROOT . '/' . $rel, $rel);
            $zip->close();
            $log[] = '✓ Code gesichert: ' . basename($codeZip);
        }

        // 2. Download
        $log[] = "↓ Lade {$r['owner']}/{$r['repo']}@{$r['branch']} …";
        $url = $r['token'] !== ''
            ? "https://api.github.com/repos/{$r['owner']}/{$r['repo']}/zipball/{$r['branch']}"
            : "https://codeload.github.com/{$r['owner']}/{$r['repo']}/zip/refs/heads/{$r['branch']}";
        $res = updater_http($url, $r['token'] !== '');
        if ($res['code'] !== 200 || strlen($res['body']) < 100) return $fail('Download fehlgeschlagen (HTTP ' . $res['code'] . ') ' . $res['error']);
        file_put_contents($tmp . '/release.zip', $res['body']);
        $log[] = '✓ Heruntergeladen (' . human_size(strlen($res['body'])) . ')';

        // 3. Entpacken
        $zip = new ZipArchive();
        if ($zip->open($tmp . '/release.zip') !== true) return $fail('ZIP konnte nicht geöffnet werden.');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (str_contains($n, '..') || str_starts_with($n, '/')) return $fail('Ungültiger Pfad im ZIP: ' . $n);
        }
        $zip->extractTo($tmp . '/x');
        $zip->close();
        $dirs = glob($tmp . '/x/*', GLOB_ONLYDIR);
        if (count($dirs) !== 1) return $fail('Unerwartete ZIP-Struktur.');
        $src = $dirs[0];
        $log[] = '✓ Entpackt';

        // 4. Plausibilitätsprüfung
        foreach (['index.php', 'app/bootstrap.php', 'app/db.php', 'docs/changelog.md'] as $must) {
            if (!is_file($src . '/' . $must)) return $fail("Release unvollständig – $must fehlt.");
        }
        $newVersion = parse_changelog_version((string)file_get_contents($src . '/docs/changelog.md')) ?? '?';
        // Syntax-Check der PHP-Dateien wäre ideal, ist auf Shared-Hosting aber meist nicht möglich (kein exec)

        // 5. Wartungsmodus + Kopieren
        file_put_contents(STORAGE . '/maintenance.flag', (string)time());
        $newFiles = updater_list_files($src);
        $copied = 0;
        foreach ($newFiles as $rel) {
            $target = ROOT . '/' . $rel;
            if (!is_dir(dirname($target))) mkdir(dirname($target), 0775, true);
            if (is_file($target) && md5_file($target) === md5_file($src . '/' . $rel)) continue;
            if (!copy($src . '/' . $rel, $target)) return $fail("Kopieren fehlgeschlagen: $rel (Code-Backup: " . basename($codeZip) . ')');
            $copied++;
        }
        $log[] = "✓ $copied Datei(en) aktualisiert";

        // 6. Dateien entfernen, die im Release nicht mehr existieren (nur solche aus dem letzten Manifest)
        $manifestFile = STORAGE . '/manifest.json';
        $old = is_file($manifestFile) ? (json_decode((string)file_get_contents($manifestFile), true) ?: []) : [];
        $removed = 0;
        $releaseTops = array_flip(array_map(fn($f) => explode('/', $f)[0], $newFiles));
        foreach (array_diff($old, $newFiles) as $rel) {
            if (!isset($releaseTops[explode('/', $rel)[0]])) continue; // fremde Ordner/Dateien nie anfassen
            if (!updater_is_protected($rel) && is_file(ROOT . '/' . $rel) && @unlink(ROOT . '/' . $rel)) $removed++;
        }
        if ($removed) $log[] = "✓ $removed veraltete Datei(en) entfernt";
        file_put_contents($manifestFile, json_encode($newFiles));

        if (function_exists('opcache_reset')) @opcache_reset();
        @unlink(STORAGE . '/maintenance.flag');
        $log[] = "✓ Update auf Version $newVersion abgeschlossen";
        $log[] = '→ Datenbank-Migrationen laufen beim nächsten Seitenaufruf automatisch.';
        updater_prune_backups();
        @file_put_contents(STORAGE . '/logs/update.log', date('c') . ' ' . APP_VERSION . " → $newVersion ($copied geändert, $removed entfernt)\n", FILE_APPEND);
        return ['success' => true, 'log' => $log, 'version' => $newVersion];
    } catch (Throwable $e) {
        return $fail('Fehler: ' . $e->getMessage());
    } finally {
        updater_rrmdir($tmp);
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
