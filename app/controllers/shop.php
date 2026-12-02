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
$action = $parts[1] ?? '';

// ── Datei-Download / Viewer-Vorschau ──────────────────────────────────────
if ($parts[0] === 'download' || $parts[0] === 'preview') {
    $file = q_one('SELECT * FROM product_files WHERE id = ?', [(int)($parts[1] ?? 0)]);
    $p = $file ? q_one('SELECT * FROM products WHERE id = ?', [$file['product_id']]) : null;
    if (!$file || !$p || (!$p['published'] && !is_admin())) not_found();
    $access = download_access($p, $u);

    if ($parts[0] === 'preview') {
        // Vorschau-Dateien für den 3D-Viewer sind immer öffentlich sichtbar
        if (!$file['is_preview'] && !is_scad_preview($file) && !can_download_file($access, (int)$file['id'])) forbidden();
        send_file(STORAGE . '/files/' . $file['stored_name'], $file['original_name'], true);
    }

    if (is_scad_preview($file) && !is_admin()) not_found();
    if (!can_download_file($access, (int)$file['id'])) {
        flash('error', $u ? 'Diese Datei ist für dich noch nicht freigeschaltet.' : 'Bitte melde dich an, um diese Datei herunterzuladen.');
        redirect($u ? url('shop/' . $p['slug']) : url('login', ['next' => url('shop/' . $p['slug'])]));
    }
    q('INSERT INTO download_log (product_id, file_id, user_id) VALUES (?, ?, ?)', [$p['id'], $file['id'], $u['id'] ?? null]);
    q('UPDATE products SET downloads_count = downloads_count + 1 WHERE id = ?', [$p['id']]);
    send_file(STORAGE . '/files/' . $file['stored_name'], $file['original_name']);
}

// ── Warenkorb ─────────────────────────────────────────────────────────────
if ($action === 'cart') {
    if (is_post()) {
        csrf_check();
        $do = $_POST['do'] ?? '';
        if (isset($_POST['remove'])) $do = 'remove';
        if ($do === 'add') {
            $p = q_one('SELECT * FROM products WHERE id = ? AND published = 1', [(int)($_POST['product_id'] ?? 0)]);
            if (!$p) not_found();
            $variants = product_variants((int)$p['id']);
            $vid = (int)($_POST['variant_id'] ?? 0) ?: null;
            $v = $vid ? q_one('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND active = 1', [$vid, $p['id']]) : null;
            if ($variants && !$v) {
                flash('error', 'Bitte eine Variante wählen.');
                redirect(url('shop/' . $p['slug']));
            }
            $kind = $v['kind'] ?? 'download';
            $price = (int)($v['price_cents'] ?? $p['price_cents']);
            if ($kind === 'download' && $price === 0) {
                flash('info', 'Diese Variante ist gratis – die Dateien kannst du direkt herunterladen.');
                redirect(url('shop/' . $p['slug']));
            }
            $alreadyOwned = $kind === 'download' && $u && q_val("SELECT 1 FROM order_items i JOIN orders o ON o.id = i.order_id
                WHERE o.user_id = ? AND i.product_id = ? AND i.kind = 'download' AND o.status IN ('pending','paid','shipped')
                AND (i.variant_id = ? OR (? IS NULL AND i.variant_id IS NULL))", [$u['id'], $p['id'], $vid, $vid]);
            if ($alreadyOwned) {
                flash('info', 'Diesen Download hast du bereits gekauft bzw. bestellt – siehe „Mein Konto“.');
                redirect(url('shop/' . $p['slug']));
            }
            $qty = $kind === 'download' ? 1 : max(1, min(99, (int)($_POST['qty'] ?? 1)));
            $current = cart_raw()[cart_key((int)$p['id'], $vid)] ?? 0;
            $newQty = $kind === 'download' ? 1 : $current + $qty;
            if ($v && $v['stock'] !== null && $newQty > (int)$v['stock']) {
                flash('error', (int)$v['stock'] > 0 ? 'Nur noch ' . (int)$v['stock'] . ' Stück verfügbar.' : 'Diese Variante ist leider ausverkauft.');
                redirect(url('shop/' . $p['slug']));
            }
            cart_set((int)$p['id'], $vid, $newQty);
            flash('success', '„' . $p['title'] . ($v ? ' – ' . $v['label'] : '') . '“ liegt im Warenkorb.');
            redirect(($_POST['then'] ?? '') === 'stay' ? url('shop/' . $p['slug']) : url('shop/cart'));
        }
        if ($do === 'update') {
            $before = cart_raw();
            foreach ((array)($_POST['qty'] ?? []) as $key => $qty) {
                if (!isset($before[$key])) continue;
                [$pid, $vid] = array_map('intval', explode(':', (string)$key) + [1 => 0]);
                cart_set($pid, $vid ?: null, max(0, (int)$qty));
            }
            $wanted = cart_raw();
            $items = cart_items(); // Lagerstände/Mengen prüfen
            $capped = array_filter($items, fn($i) => ($wanted[$i['key']] ?? 0) > $i['qty']);
            if ($capped) {
                $i = reset($capped);
                flash('info', 'Von „' . $i['title'] . ($i['variant_label'] ? ' – ' . $i['variant_label'] : '') . '“ sind nur ' . $i['qty'] . ' Stück verfügbar.');
            } else {
                flash('success', 'Warenkorb aktualisiert.');
            }
        }
        if ($do === 'remove') {
            [$pid, $vid] = array_map('intval', explode(':', (string)($_POST['remove'] ?? $_POST['key'] ?? '')) + [1 => 0]);
            cart_set($pid, $vid ?: null, 0);
            flash('success', 'Artikel entfernt.');
        }
        redirect(url('shop/cart'));
    }
    $items = cart_items();
    view('cart', ['title' => 'Warenkorb', 'items' => $items, 'needsShipping' => cart_needs_shipping($items)]);
    return;
}

// ── Kasse ─────────────────────────────────────────────────────────────────
if ($action === 'checkout') {
    $u = require_login();
    $items = cart_items();
    if (!$items) {
        flash('info', 'Dein Warenkorb ist leer.');
        redirect(url('shop'));
    }
    $needsShipping = cart_needs_shipping($items);
    $hasDigital = (bool)array_filter($items, fn($i) => $i['kind'] === 'download');
    $methods = shipping_methods();
    $itemsCents = array_sum(array_column($items, 'sum'));
    $in = [
        'name'    => trim((string)($_POST['name'] ?? $_SESSION['last_address']['name'] ?? '')),
        'street'  => trim((string)($_POST['street'] ?? $_SESSION['last_address']['street'] ?? '')),
        'zip'     => trim((string)($_POST['zip'] ?? $_SESSION['last_address']['zip'] ?? '')),
        'city'    => trim((string)($_POST['city'] ?? $_SESSION['last_address']['city'] ?? '')),
        'country' => trim((string)($_POST['country'] ?? $_SESSION['last_address']['country'] ?? 'Österreich')),
        'note'    => trim((string)($_POST['note'] ?? '')),
        'method'  => (int)($_POST['method'] ?? 0),
    ];
    $errors = [];
    if (is_post()) {
        csrf_check();
        $method = null;
        if ($needsShipping) {
            $method = $methods[$in['method']] ?? null;
            if (!$method) $errors[] = 'Bitte eine Versandart wählen.';
            $isPickup = $method && $method['cents'] === 0 && stripos($method['name'], 'abhol') !== false;
            if ($in['name'] === '') $errors[] = 'Bitte deinen Namen angeben.';
            if (!$isPickup && ($in['street'] === '' || $in['zip'] === '' || $in['city'] === '' || $in['country'] === '')) {
                $errors[] = 'Bitte die vollständige Lieferadresse angeben.';
            }
        }
        if (mb_strlen($in['note']) > 1000) $errors[] = 'Anmerkung ist zu lang.';
        if (empty($_POST['terms'])) $errors[] = 'Bitte AGB und Widerrufsbelehrung akzeptieren.';
        $paidDigital = (bool)array_filter($items, fn($i) => $i['kind'] === 'download' && $i['price'] > 0);
        if ($paidDigital && empty($_POST['digital_consent'])) $errors[] = 'Bitte der sofortigen Bereitstellung der Downloads zustimmen.';
        // Preise könnten sich seit dem Laden der Seite geändert haben
        if ((int)($_POST['expected_items'] ?? $itemsCents) !== $itemsCents) $errors[] = 'Preise haben sich zwischenzeitlich geändert – bitte prüfen und erneut absenden.';

        if (!$errors) {
            $addr = $needsShipping ? $in : [];
            if ($needsShipping) $_SESSION['last_address'] = array_intersect_key($in, array_flip(['name', 'street', 'zip', 'city', 'country']));
            $oid = order_create($u, $items, $method, $addr, $in['note']);
            $o = q_one('SELECT * FROM orders WHERE id = ?', [$oid]);
            $_SESSION['cart'] = [];

            $summary = order_summary_text($o);
            if ($o['status'] === 'pending') {
                $pay = trim(strip_tags(str_replace('**', '', (string)setting('payment_info'))));
                send_mail($u['email'], 'Deine Bestellung ' . $o['reference'],
                    "Hallo {$u['username']},\n\ndanke für deine Bestellung!\n\n$summary\n\n"
                    . 'Bitte überweise ' . money((int)$o['total_cents']) . " mit dem Verwendungszweck {$o['reference']}.\n"
                    . ($pay ? "\n$pay\n" : '') . (setting('paypal_me') ? "\nPayPal: " . rtrim(setting('paypal_me'), '/') . '/' . number_format($o['total_cents'] / 100, 2, '.', '') . "EUR\n" : '')
                    . ($paidDigital ? "\nBestätigung gemäß § 7 Abs. 3 FAGG: Du hast ausdrücklich zugestimmt, dass wir vor Ablauf der Widerrufsfrist mit der Bereitstellung der Downloads beginnen, und zur Kenntnis genommen, dass du dadurch dein Rücktrittsrecht für diese digitalen Inhalte verlierst.\n" : '')
                    . "\nNach Zahlungseingang " . ($hasDigital ? 'werden deine Downloads freigeschaltet' : '') . ($hasDigital && $needsShipping ? ' und ' : '') . ($needsShipping ? 'wird dein Paket gedruckt bzw. versendet' : '') . ".\n\n"
                    . 'Deine Bestellungen: ' . abs_url('account') . "\n\n" . setting('site_name', 'dannerbam'));
            }
            notify_admin('Neue Bestellung ' . $o['reference'] . ' (' . money((int)$o['total_cents']) . ')',
                "{$u['username']} ({$u['email']})\n\n$summary\n" . ($o['note'] ? "\nAnmerkung: {$o['note']}\n" : '') . "\n" . abs_url('admin/order/' . $oid));
            flash('success', 'Danke! Deine Bestellung ' . $o['reference'] . ' ist eingegangen.' . ($o['status'] === 'pending' ? ' Die Zahlungsinformationen findest du unten.' : ''));
            redirect(url('account') . '#order-' . $oid);
        }
    }
    view('checkout', ['title' => 'Kasse', 'items' => $items, 'needsShipping' => $needsShipping, 'hasDigital' => $hasDigital,
        'methods' => $methods, 'itemsCents' => $itemsCents, 'in' => $in, 'errors' => $errors]);
    return;
}

// ── Produktdetail ─────────────────────────────────────────────────────────
if ($action !== '') {
    $p = q_one('SELECT * FROM products WHERE slug = ?', [$action]);
    if (!$p || (!$p['published'] && !is_admin())) not_found('Produkt nicht gefunden.');
    $files = q_all('SELECT * FROM product_files WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    $images = q_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$p['id']]);
    $variants = product_variants((int)$p['id']);
    $access = download_access($p, $u);

    // Dateien je Variante (für die Anzeige "enthält: …")
    $variantFiles = [];
    foreach ($variants as $v) {
        $variantFiles[$v['id']] = array_map('intval', array_column(q_all('SELECT file_id FROM variant_files WHERE variant_id = ?', [$v['id']]), 'file_id'));
    }
    // Offene Bestellung mit diesem Produkt?
    $pendingOrder = $u ? q_one("SELECT o.* FROM orders o JOIN order_items i ON i.order_id = o.id
        WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'pending' ORDER BY o.id DESC LIMIT 1", [$u['id'], $p['id']]) : null;

    $viewerFiles = array_values(array_filter($files, fn($f) => in_array(file_ext($f['original_name']), viewer_exts(), true)
        && ($f['is_preview'] || is_scad_preview($f) || can_download_file($access, (int)$f['id']))));
    usort($viewerFiles, fn($a, $b) => ($b['is_preview'] || is_scad_preview($b)) <=> ($a['is_preview'] || is_scad_preview($a)));
    $downloadFiles = array_values(array_filter($files, fn($f) => !$f['is_preview'] && !is_scad_preview($f)));
    // Für den Admin-Hinweis: was sehen normale Besucher im Viewer?
    $publicViewer = array_values(array_filter($viewerFiles, fn($f) => $f['is_preview'] || is_scad_preview($f)));

    view('shop_detail', [
        'title' => $p['title'], 'p' => $p, 'files' => $downloadFiles, 'images' => $images, 'variants' => $variants,
        'variantFiles' => $variantFiles, 'viewerFiles' => $viewerFiles, 'publicViewer' => $publicViewer, 'access' => $access, 'pendingOrder' => $pendingOrder,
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
if (($_GET['printed'] ?? '') === '1') $where[] = "EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = products.id AND v.kind = 'physical' AND v.active = 1)";
if ($search !== '') {
    $where[] = '(title LIKE ? OR summary LIKE ? OR tags LIKE ?)';
    array_push($args, "%$search%", "%$search%", "%$search%");
}
$sort = $_GET['sort'] ?? 'new';
$order = match ($sort) {
    'popular' => 'downloads_count DESC',
    'price'   => 'COALESCE((SELECT MIN(v.price_cents) FROM product_variants v WHERE v.product_id = products.id AND v.active = 1), price_cents) ASC',
    default   => 'featured DESC, created_at DESC',
};
$products = q_all('SELECT * FROM products WHERE ' . implode(' AND ', $where) . " ORDER BY $order", $args);
view('shop', ['title' => 'Shop & Downloads', 'products' => $products, 'type' => $type, 'search' => $search, 'sort' => $sort,
    'printed' => ($_GET['printed'] ?? '') === '1']);
