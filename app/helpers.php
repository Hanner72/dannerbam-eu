<?php
// ── Ausgabe ───────────────────────────────────────────────────────────────
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

// ── URLs ──────────────────────────────────────────────────────────────────
function base_url(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $cfg = config('base_url');
    if ($cfg !== null) return $b = rtrim($cfg, '/');
    // Verzeichnis des Front-Controllers (index.php / install.php / admin-Skripte liegen im Root)
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return $b = rtrim($dir === '.' ? '' : $dir, '/');
}

function full_base_url(): string
{
    return (is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_url();
}

/** URL zu einer Route, z.B. url('forum/thread/5', ['page' => 2]) */
function url(string $route = '', array $query = []): string
{
    $route = trim($route, '/');
    if (config('pretty_urls')) {
        $u = base_url() . '/' . $route;
        return $query ? $u . '?' . http_build_query($query) : $u;
    }
    if ($route === '') {
        return base_url() . '/' . ($query ? '?' . http_build_query($query) : '');
    }
    return base_url() . '/index.php?' . http_build_query(['r' => $route] + $query);
}

function asset(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : APP_VERSION;
    return base_url() . '/' . ltrim($path, '/') . '?v=' . $v;
}

function media_url(?string $name): string
{
    return $name ? base_url() . '/media/' . rawurlencode($name) : '';
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function current_route(): string
{
    return trim((string)($_GET['r'] ?? ''), '/');
}

// ── Flash-Nachrichten ─────────────────────────────────────────────────────
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ── CSRF ──────────────────────────────────────────────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Bytes aus php.ini-Angaben wie "8M" */
function ini_bytes(string $key): int
{
    $v = trim((string)ini_get($key));
    $n = (int)$v;
    return match (strtoupper(substr($v, -1))) { 'G' => $n << 30, 'M' => $n << 20, 'K' => $n << 10, default => $n };
}

/** Max. Größe eines Uploads (kleinerer Wert aus upload_max_filesize und post_max_size) */
function max_upload_bytes(): int
{
    $a = ini_bytes('upload_max_filesize');
    $b = ini_bytes('post_max_size');
    return min($a ?: PHP_INT_MAX, $b ?: PHP_INT_MAX);
}

function csrf_check(): void
{
    // Formular größer als post_max_size → PHP verwirft ALLE Felder. Klare Meldung statt "Token ungültig".
    $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if (is_post() && !$_POST && !$_FILES && $len > 0 && ini_bytes('post_max_size') > 0 && $len > ini_bytes('post_max_size')) {
        $msg = 'Upload zu groß: ' . human_size($len) . ' – der Server erlaubt max. ' . human_size(ini_bytes('post_max_size')) . ' pro Speichern. Dateien einzeln oder kleiner hochladen.';
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            http_response_code(413);
            exit($msg);
        }
        flash('error', $msg);
        redirect($_SERVER['REQUEST_URI'] ?? url());
    }
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(403);
        exit('Sicherheits-Token ungültig. Bitte Seite neu laden und erneut versuchen.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// ── Views ─────────────────────────────────────────────────────────────────
/** Rendert app/views/$view.php im Layout. */
function view(string $view, array $data = [], ?string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    $title = $data['title'] ?? null;
    require APP . '/views/' . $layout . '.php';
}

function partial(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP . '/views/' . $view . '.php';
}

function not_found(string $msg = 'Seite nicht gefunden'): never
{
    http_response_code(404);
    view('error', ['title' => '404', 'code' => 404, 'message' => $msg]);
    exit;
}

function forbidden(string $msg = 'Kein Zugriff'): never
{
    http_response_code(403);
    view('error', ['title' => '403', 'code' => 403, 'message' => $msg]);
    exit;
}

// ── Formatierung ──────────────────────────────────────────────────────────
function money(int $cents): string
{
    return $cents === 0 ? 'Gratis' : number_format($cents / 100, 2, ',', '.') . ' €';
}

function fmt_date(?string $dt, bool $time = true): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    return date($time ? 'd.m.Y H:i' : 'd.m.Y', $ts);
}

function time_ago(?string $dt): string
{
    if (!$dt) return '';
    $d = time() - strtotime($dt);
    if ($d < 60) return 'gerade eben';
    if ($d < 3600) return 'vor ' . floor($d / 60) . ' Min.';
    if ($d < 86400) return 'vor ' . floor($d / 3600) . ' Std.';
    if ($d < 86400 * 7) { $n = floor($d / 86400); return 'vor ' . $n . ($n == 1 ? ' Tag' : ' Tagen'); }
    return fmt_date($dt, false);
}

function human_size(int $bytes): string
{
    $u = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $n = (float)$bytes;
    while ($n >= 1024 && $i < 3) { $n /= 1024; $i++; }
    return number_format($n, $i ? 1 : 0, ',', '.') . ' ' . $u[$i];
}

function slugify(string $s): string
{
    $s = strtr(mb_strtolower($s), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'eintrag';
}

function excerpt(string $s, int $len = 160): string
{
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)));
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

function product_types(): array
{
    return ['3d' => '3D-Druck', 'software' => 'Software', 'other' => 'Sonstiges'];
}

/** Dateiendungen, die der 3D-Viewer darstellen kann */
function viewer_exts(): array
{
    return ['stl', 'obj', '3mf', 'glb', 'gltf'];
}

function file_ext(string $name): string
{
    return strtolower(pathinfo($name, PATHINFO_EXTENSION));
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Inline-SVG-Icon aus dem Sprite */
function icon(string $name, string $class = ''): string
{
    return '<svg class="ico ' . e($class) . '" aria-hidden="true"><use href="' . e(base_url()) . '/assets/img/icons.svg#' . e($name) . '"></use></svg>';
}

// ── Uploads ───────────────────────────────────────────────────────────────
/**
 * Speichert eine hochgeladene Datei. $public=true → media/ (Bilder), sonst storage/files/.
 * Gibt den gespeicherten (zufälligen) Dateinamen zurück.
 */
function store_upload(array $f, array $allowedExt, bool $public): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload fehlgeschlagen (Code ' . ($f['error'] ?? '?') . ') – evtl. zu groß? Max: ' . ini_get('upload_max_filesize'));
    }
    $ext = file_ext($f['name']);
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Dateityp .' . $ext . ' nicht erlaubt. Erlaubt: ' . implode(', ', $allowedExt));
    }
    if ($public && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Datei ist kein gültiges Bild.');
    }
    $dir = $public ? MEDIA : STORAGE . '/files';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Datei konnte nicht gespeichert werden (Schreibrechte?)');
    }
    return $name;
}

/** $_FILES['x'] mit multiple → Liste einzelner Dateien */
function upload_list(?array $f): array
{
    if (!$f || !isset($f['name'])) return [];
    if (!is_array($f['name'])) return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function image_exts(): array
{
    return ['jpg', 'jpeg', 'png', 'gif', 'webp'];
}

/** Aus einer .scad erzeugte 3D-Vorschau – immer öffentliche Vorschau, nie Download */
function is_scad_preview(array $f): bool
{
    return str_ends_with(strtolower((string)$f['original_name']), '.scad.glb');
}

function download_exts(): array
{
    return ['zip', '7z', 'rar', 'exe', 'msi', 'dmg', 'appimage', 'deb', 'apk', 'jar', 'py', 'pdf', 'txt', 'md',
        'stl', 'obj', '3mf', 'step', 'stp', 'f3d', 'f3z', 'scad', 'glb', 'gltf', 'gcode', 'bgcode', 'iges', 'igs', 'dxf', 'svg'];
}

// ── E-Mail ────────────────────────────────────────────────────────────────
/** Einfache Benachrichtigung an die Admin-Adresse aus den Einstellungen (PHP mail()). */
function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = setting('mail_from', 'noreply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'dannerbam.eu'));
    $headers = "From: " . setting('site_name', 'dannerbam') . " <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}

function notify_admin(string $subject, string $body): void
{
    $to = setting('admin_email');
    if ($to) send_mail($to, '[' . setting('site_name', 'dannerbam') . '] ' . $subject, $body);
}

// ── Branding ──────────────────────────────────────────────────────────────
/** Logo: im Admin hochgeladenes Logo, sonst das mitgelieferte dannerbam-Logo */
function logo_url(int $size = 240): string
{
    if (setting('logo')) return media_url(setting('logo'));
    $size = $size <= 96 ? 96 : ($size <= 240 ? 240 : 640);
    return asset("assets/img/logo-$size.png");
}

/** "dannerbam_tv" → DANNER + BAM (grün) + _TV (orange), wie im Logo */
function brand_html(string $name): string
{
    if (preg_match('/^(.*?)(bam)(.*)$/i', $name, $m)) {
        return e($m[1]) . '<span class="bam">' . e($m[2]) . '</span>' . ($m[3] !== '' ? '<span class="suffix">' . e($m[3]) . '</span>' : '');
    }
    return e($name);
}
