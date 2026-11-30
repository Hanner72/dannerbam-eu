<?php
/** @var array $parts */

function send_file(string $path, string $downloadName, bool $inline = false): never
{
    if (!is_file($path)) not_found('Datei nicht gefunden.');
    while (ob_get_level()) ob_end_clean();
    $ext = file_ext($downloadName);
    $mime = [
        'stl' => 'model/stl', 'obj' => 'model/obj', '3mf' => 'model/3mf', 'glb' => 'model/gltf-binary',
        'gltf' => 'model/gltf+json', 'zip' => 'application/zip', 'pdf' => 'application/pdf',
    ][$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    $safe = preg_replace('/[^\w.\- ]+/u', '_', $downloadName);
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
    header('Cache-Control: private, max-age=' . ($inline ? 3600 : 0));
    header('X-Robots-Tag: noindex');
    $fp = fopen($path, 'rb');
    while (!feof($fp)) {
        echo fread($fp, 1 << 16);
        flush();
    }
    fclose($fp);
    exit;
}

$u = user();

// ── Datei-Download ────────────────────────────────────────────────────────
if ($parts[0] === 'download' || $parts[0] === 'preview') {
    $file = q_one('SELECT f.*, p.price_cents, p.published, p.id AS pid FROM product_files f JOIN products p ON p.id = f.product_id WHERE f.id = ?', [(int)($parts[1] ?? 0)]);
    if (!$file || (!$file['published'] && !is_admin())) not_found();
    $product = ['id' => $file['pid'], 'price_cents' => $file['price_cents']];

    if ($parts[0] === 'preview') {
        // Vorschau-Dateien für den 3D-Viewer sind immer öffentlich sichtbar
        if (!$file['is_preview'] && !can_download($product, $u)) forbidden();
        send_file(STORAGE . '/files/' . $file['stored_name'], $file['original_name'], true);
    }

    if (!can_download($product, $u)) {
        flash('error', $u ? 'Dieses Produkt ist noch nicht freigeschaltet.' : 'Bitte melde dich an, um diese Datei herunterzuladen.');
        redirect($u ? url('account') : url('login'));
    }
    q('INSERT INTO download_log (product_id, file_id, user_id) VALUES (?, ?, ?)', [$file['pid'], $file['id'], $u['id'] ?? null]);
    q('UPDATE products SET downloads_count = downloads_count + 1 WHERE id = ?', [$file['pid']]);
    send_file(STORAGE . '/files/' . $file['stored_name'], $file['original_name']);
}

// ── Kaufen (Bestellung anlegen) ───────────────────────────────────────────
if (($parts[1] ?? '') === 'buy' && is_post()) {
    csrf_check();
    $u = require_login();
    $p = q_one('SELECT * FROM products WHERE id = ? AND published = 1', [(int)($parts[2] ?? 0)]);
    if (!$p) not_found();
    if ((int)$p['price_cents'] === 0) redirect(url('shop/' . $p['slug']));
    $existing = q_one("SELECT * FROM orders WHERE user_id = ? AND product_id = ? AND status IN ('pending','paid')", [$u['id'], $p['id']]);
    if (!$existing) {
        $ref = 'DB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        q('INSERT INTO orders (user_id, product_id, price_cents, reference) VALUES (?, ?, ?, ?)', [$u['id'], $p['id'], $p['price_cents'], $ref]);
        notify_admin('Neue Bestellung ' . $ref, "{$u['username']} ({$u['email']}) hat „{$p['title']}“ um " . money((int)$p['price_cents']) . " bestellt.\n\n" . full_base_url() . '/' . ltrim(str_replace(base_url(), '', url('admin/orders')), '/'));
        flash('success', 'Bestellung angelegt! Die Zahlungsinformationen findest du unten.');
    }
    redirect(url('account'));
}

// ── Produktdetail ─────────────────────────────────────────────────────────
if (isset($parts[1]) && $parts[1] !== '') {
    $p = q_one('SELECT * FROM products WHERE slug = ?', [$parts[1]]);
    if (!$p || (!$p['published'] && !is_admin())) not_found('Produkt nicht gefunden.');
    $files = q_all('SELECT * FROM product_files WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    $images = q_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    $order = $u ? q_one("SELECT * FROM orders WHERE user_id = ? AND product_id = ? AND status IN ('pending','paid') ORDER BY id DESC", [$u['id'], $p['id']]) : null;

    // Viewer-Dateien: explizite Vorschau-Dateien, sonst (bei Gratis/Freigeschaltet) alle 3D-Dateien
    $canDl = can_download($p, $u);
    $viewerFiles = array_values(array_filter($files, fn($f) => in_array(file_ext($f['original_name']), viewer_exts(), true)
        && ($f['is_preview'] || $canDl)));
    usort($viewerFiles, fn($a, $b) => $b['is_preview'] <=> $a['is_preview']);
    $downloadFiles = array_values(array_filter($files, fn($f) => !$f['is_preview']));

    view('shop_detail', [
        'title' => $p['title'], 'p' => $p, 'files' => $downloadFiles, 'images' => $images,
        'viewerFiles' => $viewerFiles, 'canDl' => $canDl, 'order' => $order,
        'metaDescription' => $p['summary'],
    ]);
    return;
}

// ── Übersicht ─────────────────────────────────────────────────────────────
$type = $_GET['type'] ?? '';
$search = trim((string)($_GET['q'] ?? ''));
$where = ['published = 1'];
$args = [];
if (isset(product_types()[$type])) { $where[] = 'type = ?'; $args[] = $type; }
if ($search !== '') {
    $where[] = '(title LIKE ? OR summary LIKE ? OR tags LIKE ?)';
    array_push($args, "%$search%", "%$search%", "%$search%");
}
$sort = $_GET['sort'] ?? 'new';
$order = match ($sort) {
    'popular' => 'downloads_count DESC',
    'price'   => 'price_cents ASC',
    default   => 'featured DESC, created_at DESC',
};
$products = q_all('SELECT * FROM products WHERE ' . implode(' AND ', $where) . " ORDER BY $order", $args);
view('shop', ['title' => 'Shop & Downloads', 'products' => $products, 'type' => $type, 'search' => $search, 'sort' => $sort]);
