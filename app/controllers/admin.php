<?php
/** @var array $parts */
$admin = require_admin();
$sub = $parts[1] ?? '';

// ── Dashboard ─────────────────────────────────────────────────────────────
if ($sub === '') {
    $stats = [
        'users'     => (int)q_val('SELECT COUNT(*) FROM users'),
        'products'  => (int)q_val('SELECT COUNT(*) FROM products'),
        'downloads' => (int)q_val('SELECT COUNT(*) FROM download_log'),
        'dl30'      => (int)q_val("SELECT COUNT(*) FROM download_log WHERE created_at > datetime('now','localtime','-30 days')"),
        'pending'   => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
        'revenue'   => (int)q_val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE status IN ('paid','shipped')"),
        'toship'    => (int)q_val("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.status = 'paid' AND i.kind = 'physical'"),
        'posts'     => (int)q_val('SELECT COUNT(*) FROM forum_posts'),
    ];
    $latestPosts = q_all('SELECT p.id, p.body, p.created_at, t.title, t.id AS tid, u.username FROM forum_posts p
        JOIN forum_threads t ON t.id = p.thread_id LEFT JOIN users u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 8');
    $topProducts = q_all('SELECT title, slug, downloads_count FROM products ORDER BY downloads_count DESC LIMIT 5');
    // Sicherheitscheck: storage/ darf von außen nicht erreichbar sein (.htaccess aktiv?)
    $storageOpen = http_get(full_base_url() . '/storage/index.html', 4) !== null;
    view('admin/dashboard', ['title' => 'Admin', 'storageOpen' => $storageOpen, 'stats' => $stats, 'latestPosts' => $latestPosts, 'topProducts' => $topProducts]);
    return;
}

// ── Einstellungen ─────────────────────────────────────────────────────────
if ($sub === 'settings') {
    $keys = ['site_name', 'site_tagline', 'hero_title', 'hero_text', 'accent_color', 'admin_email', 'mail_from',
        'youtube_channel_id', 'youtube_url', 'instagram_url', 'instagram_handle', 'instagram_posts',
        'tiktok_url', 'github_url', 'discord_url', 'printables_url', 'thingiverse_url',
        'payment_info', 'paypal_me', 'shipping_methods', 'free_shipping_from', 'registration_open'];
    if (is_post()) {
        csrf_check();
        foreach ($keys as $k) {
            if ($k === 'registration_open') { setting_set($k, empty($_POST[$k]) ? '0' : '1'); continue; }
            setting_set($k, trim((string)($_POST[$k] ?? '')));
        }
        // Avatar / Logo
        foreach (['logo', 'hero_image'] as $img) {
            if (!empty($_FILES[$img]['name'])) {
                try {
                    setting_set($img, store_upload($_FILES[$img], array_merge(image_exts(), ['svg']), true));
                } catch (RuntimeException $e) {
                    flash('error', $e->getMessage());
                }
            }
            if (!empty($_POST['remove_' . $img])) setting_set($img, '');
        }
        @unlink(STORAGE . '/cache/yt_' . trim((string)($_POST['youtube_channel_id'] ?? '')) . '.json');
        flash('success', 'Einstellungen gespeichert.');
        redirect(url('admin/settings'));
    }
    view('admin/settings', ['title' => 'Einstellungen', 's' => setting()]);
    return;
}

// ── Produkte ──────────────────────────────────────────────────────────────
if ($sub === 'products') {
    $products = q_all('SELECT p.*, (SELECT COUNT(*) FROM product_files f WHERE f.product_id = p.id) AS file_count FROM products p ORDER BY p.updated_at DESC');
    view('admin/products', ['title' => 'Produkte', 'products' => $products]);
    return;
}

// ── Upload in Teilstücken (umgeht post_max_size/upload_max_filesize des Hosters) ──
if ($sub === 'upload-chunk' && is_post()) {
    csrf_check();
    header('Content-Type: application/json');
    $fail = function (string $msg) { http_response_code(400); exit(json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE)); };
    $uid = (string)($_POST['upload_id'] ?? '');
    $idx = (int)($_POST['index'] ?? -1);
    $total = (int)($_POST['total'] ?? 0);
    $name = basename(str_replace('\\', '/', (string)($_POST['name'] ?? '')));
    if (!preg_match('/^[a-f0-9]{32}$/', $uid) || $idx < 0 || $total < 1 || $idx >= $total || $total > 100000) $fail('Ungültige Anfrage');
    if ($name === '' || !in_array(file_ext($name), download_exts(), true)) $fail('Dateityp nicht erlaubt: ' . $name);
    $chunk = $_FILES['chunk'] ?? null;
    if (!$chunk || $chunk['error'] !== UPLOAD_ERR_OK) $fail('Teilstück fehlerhaft (Code ' . ($chunk['error'] ?? '?') . ')');

    $base = STORAGE . '/tmp/chunks';
    if (!is_dir($base)) mkdir($base, 0775, true);
    // Alte, abgebrochene Uploads (> 1 Tag) aufräumen
    foreach (glob($base . '/*') ?: [] as $old) {
        if (filemtime($old) >= time() - 86400) continue;
        if (is_dir($old)) {
            foreach (glob($old . '/*') ?: [] as $x) @unlink($x);
            @rmdir($old);
        } else {
            @unlink($old);
        }
    }
    $dir = $base . '/' . $uid;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!move_uploaded_file($chunk['tmp_name'], sprintf('%s/%06d.part', $dir, $idx))) $fail('Teilstück konnte nicht gespeichert werden');

    $parts = glob($dir . '/*.part') ?: [];
    if (count($parts) < $total) exit(json_encode(['ok' => true, 'done' => false]));

    // Alle Teile da → zusammensetzen
    sort($parts);
    $target = $base . '/' . $uid . '.bin';
    $out = fopen($target, 'wb');
    foreach ($parts as $part) {
        $in = fopen($part, 'rb');
        stream_copy_to_stream($in, $out);
        fclose($in);
        unlink($part);
    }
    fclose($out);
    @rmdir($dir);
    file_put_contents($base . '/' . $uid . '.json', json_encode(['name' => $name, 'size' => filesize($target)]));
    exit(json_encode(['ok' => true, 'done' => true, 'size' => filesize($target)]));
}

if ($sub === 'product') {
    $id = ($parts[2] ?? 'new') === 'new' ? 0 : (int)$parts[2];
    $p = $id ? q_one('SELECT * FROM products WHERE id = ?', [$id]) : null;
    if ($id && !$p) not_found();
    $errors = [];

    if (is_post()) {
        csrf_check();
        $do = $_POST['do'] ?? 'save';

        if ($do === 'delete' && $p) {
            foreach (q_all('SELECT stored_name FROM product_files WHERE product_id = ?', [$p['id']]) as $f) @unlink(STORAGE . '/files/' . $f['stored_name']);
            foreach (q_all('SELECT stored_name FROM product_images WHERE product_id = ?', [$p['id']]) as $f) @unlink(MEDIA . '/' . $f['stored_name']);
            if ($p['cover_image']) @unlink(MEDIA . '/' . $p['cover_image']);
            q('DELETE FROM products WHERE id = ?', [$p['id']]);
            flash('success', 'Produkt gelöscht.');
            redirect(url('admin/products'));
        }
        if ($do === 'delete_file' && $p) {
            $f = q_one('SELECT * FROM product_files WHERE id = ? AND product_id = ?', [(int)$_POST['file_id'], $p['id']]);
            if ($f) { @unlink(STORAGE . '/files/' . $f['stored_name']); q('DELETE FROM product_files WHERE id = ?', [$f['id']]); }
            redirect(url('admin/product/' . $p['id']) . '#files');
        }
        if ($do === 'scad_preview' && $p) {
            // Vom Browser aus einer .scad gerenderte GLB-Vorschau (per upload-chunk hochgeladen) übernehmen
            header('Content-Type: application/json');
            $src = q_one('SELECT * FROM product_files WHERE id = ? AND product_id = ?', [(int)($_POST['file_id'] ?? 0), $p['id']]);
            $uid = (string)($_POST['upload_id'] ?? '');
            $bin = STORAGE . '/tmp/chunks/' . $uid . '.bin';
            $meta = STORAGE . '/tmp/chunks/' . $uid . '.json';
            if (!$src || file_ext($src['original_name']) !== 'scad' || !preg_match('/^[a-f0-9]{32}$/', $uid) || !is_file($bin)) {
                http_response_code(400);
                exit(json_encode(['ok' => false, 'error' => 'Ungültige Anfrage']));
            }
            if (file_get_contents($bin, false, null, 0, 4) !== 'glTF') {
                @unlink($bin); @unlink($meta);
                http_response_code(400);
                exit(json_encode(['ok' => false, 'error' => 'Keine gültige GLB-Datei']));
            }
            $name = preg_replace('/\.scad$/i', '', $src['original_name']) . '.scad.glb';
            // Ältere Vorschau derselben SCAD ersetzen
            $old = q_one('SELECT * FROM product_files WHERE product_id = ? AND original_name = ?', [$p['id'], $name]);
            if (!is_dir(STORAGE . '/files')) mkdir(STORAGE . '/files', 0775, true);
            $stored = bin2hex(random_bytes(12)) . '.glb';
            rename($bin, STORAGE . '/files/' . $stored);
            @unlink($meta);
            $size = (int)filesize(STORAGE . '/files/' . $stored);
            if ($old) {
                @unlink(STORAGE . '/files/' . $old['stored_name']);
                q('UPDATE product_files SET stored_name = ?, size = ?, is_preview = 1 WHERE id = ?', [$stored, $size, $old['id']]);
                $fid = (int)$old['id'];
            } else {
                q('INSERT INTO product_files (product_id, label, original_name, stored_name, size, is_preview, sort) VALUES (?, ?, ?, ?, ?, 1, ?)',
                    [$p['id'], ($src['label'] ?: pathinfo($src['original_name'], PATHINFO_FILENAME)) . ' (3D aus SCAD)', $name, $stored, $size, (int)$src['sort']]);
                $fid = (int)db()->lastInsertId();
                // Noch keine Standardansicht gewählt → die SCAD-Vorschau zeigen
                if (($p['default_view'] ?? '') === '') q('UPDATE products SET default_view = ? WHERE id = ?', [(string)$fid, $p['id']]);
            }
            q("UPDATE products SET updated_at = datetime('now','localtime') WHERE id = ?", [$p['id']]);
            exit(json_encode(['ok' => true, 'file_id' => $fid]));
        }
        if ($do === 'toggle_preview' && $p) {
            q("UPDATE product_files SET is_preview = 1 - is_preview WHERE id = ? AND product_id = ? AND lower(original_name) NOT LIKE '%.scad.glb'", [(int)$_POST['file_id'], $p['id']]);
            redirect(url('admin/product/' . $p['id']) . '#files');
        }
        if ($do === 'delete_image' && $p) {
            $f = q_one('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [(int)$_POST['image_id'], $p['id']]);
            if ($f) { @unlink(MEDIA . '/' . $f['stored_name']); q('DELETE FROM product_images WHERE id = ?', [$f['id']]); }
            redirect(url('admin/product/' . $p['id']) . '#images');
        }

        // Speichern
        $in = [
            'title'       => trim((string)($_POST['title'] ?? '')),
            'slug'        => slugify(trim((string)($_POST['slug'] ?? '')) ?: (string)($_POST['title'] ?? '')),
            'type'        => isset(product_types()[$_POST['type'] ?? '']) ? $_POST['type'] : '3d',
            'summary'     => trim((string)($_POST['summary'] ?? '')),
            'description' => (string)($_POST['description'] ?? ''),
            'price_cents' => (int)round((float)str_replace(',', '.', (string)($_POST['price'] ?? '0')) * 100),
            'version'     => trim((string)($_POST['version'] ?? '')),
            'license'     => trim((string)($_POST['license'] ?? '')),
            'tags'        => trim((string)($_POST['tags'] ?? '')),
            'youtube_id'  => youtube_id($_POST['youtube'] ?? '') ?? '',
            'published'   => empty($_POST['published']) ? 0 : 1,
            'featured'    => empty($_POST['featured']) ? 0 : 1,
            'default_view' => preg_match('/^(image|all|\d+)$/', (string)($_POST['default_view'] ?? '')) ? (string)$_POST['default_view'] : '',
        ];
        if ($in['title'] === '') $errors[] = 'Titel fehlt.';
        if ($in['price_cents'] < 0) $errors[] = 'Preis ungültig.';
        if (q_val('SELECT 1 FROM products WHERE slug = ? AND id != ?', [$in['slug'], $id])) $in['slug'] .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);

        if (!$errors) {
            if ($p) {
                $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($in)));
                q("UPDATE products SET $sets, updated_at = datetime('now','localtime') WHERE id = :id", $in + ['id' => $id]);
            } else {
                q('INSERT INTO products (' . implode(',', array_keys($in)) . ') VALUES (:' . implode(',:', array_keys($in)) . ')', $in);
                $id = (int)db()->lastInsertId();
            }
            try {
                if (!empty($_FILES['cover']['name'])) {
                    $old = q_val('SELECT cover_image FROM products WHERE id = ?', [$id]);
                    q('UPDATE products SET cover_image = ? WHERE id = ?', [store_upload($_FILES['cover'], image_exts(), true), $id]);
                    if ($old) @unlink(MEDIA . '/' . $old);
                }
                foreach (upload_list($_FILES['images'] ?? null) as $img) {
                    q('INSERT INTO product_images (product_id, stored_name) VALUES (?, ?)', [$id, store_upload($img, image_exts(), true)]);
                }
                $isPreviewUpload = !empty($_POST['files_are_preview']);
                foreach ((array)($_POST['chunked'] ?? []) as $uid) {
                    $uid = (string)$uid;
                    $bin = STORAGE . '/tmp/chunks/' . $uid . '.bin';
                    $meta = STORAGE . '/tmp/chunks/' . $uid . '.json';
                    if (!preg_match('/^[a-f0-9]{32}$/', $uid) || !is_file($bin) || !is_file($meta)) continue;
                    $m = json_decode((string)file_get_contents($meta), true) ?: [];
                    $orig = basename((string)($m['name'] ?? 'datei.bin'));
                    if (!in_array(file_ext($orig), download_exts(), true)) { @unlink($bin); @unlink($meta); continue; }
                    if (!is_dir(STORAGE . '/files')) mkdir(STORAGE . '/files', 0775, true);
                    $stored = bin2hex(random_bytes(12)) . '.' . file_ext($orig);
                    if (!rename($bin, STORAGE . '/files/' . $stored)) throw new RuntimeException('Datei konnte nicht übernommen werden: ' . $orig);
                    @unlink($meta);
                    q('INSERT INTO product_files (product_id, label, original_name, stored_name, size, is_preview) VALUES (?, ?, ?, ?, ?, ?)',
                        [$id, pathinfo($orig, PATHINFO_FILENAME), $orig, $stored, (int)filesize(STORAGE . '/files/' . $stored), $isPreviewUpload ? 1 : 0]);
                }
                foreach (upload_list($_FILES['files'] ?? null) as $f) {
                    $stored = store_upload($f, download_exts(), false);
                    q('INSERT INTO product_files (product_id, label, original_name, stored_name, size, is_preview) VALUES (?, ?, ?, ?, ?, ?)',
                        [$id, pathinfo($f['name'], PATHINFO_FILENAME), $f['name'], $stored, (int)$f['size'], $isPreviewUpload ? 1 : 0]);
                }
                // Datei-Beschriftungen
                foreach ((array)($_POST['file_label'] ?? []) as $fid => $label) {
                    q('UPDATE product_files SET label = ?, sort = ? WHERE id = ? AND product_id = ?',
                        [trim((string)$label), (int)($_POST['file_sort'][$fid] ?? 0), (int)$fid, $id]);
                }
                // Varianten (bestehende: variants[<id>], neue: variants[n<zahl>])
                $productFileIds = array_map('intval', array_column(q_all('SELECT id FROM product_files WHERE product_id = ?', [$id]), 'id'));
                foreach ((array)($_POST['variants'] ?? []) as $key => $v) {
                    $isNew = str_starts_with((string)$key, 'n');
                    $label = trim((string)($v['label'] ?? ''));
                    if (!$isNew && !empty($v['delete'])) {
                        q('DELETE FROM product_variants WHERE id = ? AND product_id = ?', [(int)$key, $id]);
                        continue;
                    }
                    if ($label === '') continue; // leere Zeile
                    $row = [
                        'label'       => mb_substr($label, 0, 120),
                        'description' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($v['description'] ?? ''))), 0, 300),
                        'kind'        => isset(variant_kinds()[$v['kind'] ?? '']) ? $v['kind'] : 'download',
                        'price_cents' => max(0, (int)round((float)str_replace(',', '.', (string)($v['price'] ?? '0')) * 100)),
                        'stock'       => trim((string)($v['stock'] ?? '')) === '' ? null : max(0, (int)$v['stock']),
                        'active'      => empty($v['active']) ? 0 : 1,
                        'sort'        => (int)($v['sort'] ?? 0),
                    ];
                    if ($isNew) {
                        q('INSERT INTO product_variants (product_id, label, description, kind, price_cents, stock, active, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                            [$id, $row['label'], $row['description'], $row['kind'], $row['price_cents'], $row['stock'], $row['active'], $row['sort']]);
                        $vid = (int)db()->lastInsertId();
                    } else {
                        $vid = (int)$key;
                        if (!q_val('SELECT 1 FROM product_variants WHERE id = ? AND product_id = ?', [$vid, $id])) continue;
                        q('UPDATE product_variants SET label = ?, description = ?, kind = ?, price_cents = ?, stock = ?, active = ?, sort = ? WHERE id = ?',
                            [$row['label'], $row['description'], $row['kind'], $row['price_cents'], $row['stock'], $row['active'], $row['sort'], $vid]);
                    }
                    q('DELETE FROM variant_files WHERE variant_id = ?', [$vid]);
                    if ($row['kind'] === 'download') {
                        foreach ((array)($v['files'] ?? []) as $fid) {
                            if (in_array((int)$fid, $productFileIds, true)) q('INSERT OR IGNORE INTO variant_files (variant_id, file_id) VALUES (?, ?)', [$vid, (int)$fid]);
                        }
                    }
                }
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
                redirect(url('admin/product/' . $id));
            }
            flash('success', 'Produkt gespeichert.');
            redirect(url('admin/product/' . $id));
        }
        $p = array_merge($p ?? [], $in);
    }

    $files = $id ? q_all('SELECT * FROM product_files WHERE product_id = ? ORDER BY sort, id', [$id]) : [];
    $images = $id ? q_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort, id', [$id]) : [];
    $variants = $id ? product_variants($id, false) : [];
    $variantFiles = [];
    foreach ($variants as $v) $variantFiles[$v['id']] = array_map('intval', array_column(q_all('SELECT file_id FROM variant_files WHERE variant_id = ?', [$v['id']]), 'file_id'));
    view('admin/product_edit', ['title' => $p ? 'Produkt bearbeiten' : 'Neues Produkt', 'p' => $p ?? [], 'files' => $files, 'images' => $images,
        'variants' => $variants, 'variantFiles' => $variantFiles, 'errors' => $errors]);
    return;
}

// ── Bestellungen ──────────────────────────────────────────────────────────
if ($sub === 'order') {
    $o = q_one('SELECT o.*, u.email, u.username FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [(int)($parts[2] ?? 0)]);
    if (!$o) not_found();
    if (is_post()) {
        csrf_check();
        $do = $_POST['do'] ?? '';
        $hasPhysical = order_has_physical((int)$o['id']);
        $hasDownload = (bool)q_val("SELECT 1 FROM order_items WHERE order_id = ? AND kind = 'download'", [$o['id']]);
        $old = $o['status'];
        if ($do === 'paid' && in_array($old, ['pending', 'cancelled'], true)) {
            if ($old === 'cancelled') {
                // wieder aktivieren → Lager erneut reduzieren
                foreach (q_all("SELECT variant_id, qty FROM order_items WHERE order_id = ? AND kind = 'physical' AND variant_id IS NOT NULL", [$o['id']]) as $i)
                    q('UPDATE product_variants SET stock = MAX(0, stock - ?) WHERE id = ? AND stock IS NOT NULL', [$i['qty'], $i['variant_id']]);
            }
            q("UPDATE orders SET status = 'paid', paid_at = datetime('now','localtime') WHERE id = ?", [$o['id']]);
            send_mail($o['email'], 'Zahlung erhalten: ' . $o['reference'],
                "Hallo {$o['username']},\n\ndeine Zahlung für die Bestellung {$o['reference']} ist eingegangen – danke!\n\n"
                . ($hasDownload ? "Deine Downloads sind jetzt freigeschaltet: " . abs_url('account') . "\n" : '')
                . ($hasPhysical ? "Dein Teil wird jetzt gedruckt bzw. für den Versand vorbereitet. Du bekommst eine Nachricht, sobald es unterwegs ist.\n" : '')
                . "\n" . order_summary_text($o) . "\n\n" . setting('site_name', 'dannerbam'));
            flash('success', 'Als bezahlt markiert – Kunde wurde benachrichtigt.');
        } elseif ($do === 'shipped' && $old === 'paid') {
            $tracking = mb_substr(trim((string)($_POST['tracking'] ?? '')), 0, 100);
            q("UPDATE orders SET status = 'shipped', shipped_at = datetime('now','localtime'), tracking = ? WHERE id = ?", [$tracking ?: null, $o['id']]);
            send_mail($o['email'], 'Versendet: ' . $o['reference'],
                "Hallo {$o['username']},\n\ndeine Bestellung {$o['reference']} ist " . (stripos((string)$o['shipping_method'], 'abhol') !== false ? 'abholbereit' : 'unterwegs') . "!\n"
                . ($tracking ? "Sendungsnummer: $tracking\n" : '') . "\nViel Spaß damit!\n" . setting('site_name', 'dannerbam'));
            flash('success', 'Als versendet markiert – Kunde wurde benachrichtigt.');
        } elseif ($do === 'cancel' && in_array($old, ['pending', 'paid'], true)) {
            q("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$o['id']]);
            order_restock((int)$o['id']);
            flash('success', 'Bestellung storniert, Lagerstand zurückgebucht.');
        } elseif ($do === 'pending' && in_array($old, ['paid', 'shipped'], true)) {
            q("UPDATE orders SET status = 'pending', paid_at = NULL, shipped_at = NULL WHERE id = ?", [$o['id']]);
            flash('success', 'Zurück auf „Zahlung offen“ gesetzt (Downloads wieder gesperrt).');
        } elseif ($do === 'tracking') {
            q('UPDATE orders SET tracking = ? WHERE id = ?', [mb_substr(trim((string)($_POST['tracking'] ?? '')), 0, 100) ?: null, $o['id']]);
            flash('success', 'Sendungsnummer gespeichert.');
        }
        redirect(url('admin/order/' . $o['id']));
    }
    view('admin/order', ['title' => 'Bestellung ' . $o['reference'], 'o' => $o, 'items' => order_items((int)$o['id'])]);
    return;
}

if ($sub === 'orders') {
    $status = $_GET['status'] ?? 'open';
    $where = match ($status) {
        'open'    => "WHERE o.status = 'pending'",
        'toship'  => "WHERE o.status = 'paid' AND EXISTS (SELECT 1 FROM order_items i WHERE i.order_id = o.id AND i.kind = 'physical')",
        'paid', 'shipped', 'cancelled' => "WHERE o.status = '$status'",
        default   => '',
    };
    $orders = q_all("SELECT o.*, u.username, u.email,
            (SELECT GROUP_CONCAT(i.qty || '× ' || i.title || COALESCE(' – ' || i.variant_label, ''), '; ') FROM order_items i WHERE i.order_id = o.id) AS summary,
            (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id AND i.kind = 'physical') AS physical
        FROM orders o JOIN users u ON u.id = o.user_id $where ORDER BY o.id DESC LIMIT 300");
    $counts = [
        'open'   => (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
        'toship' => (int)q_val("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.status = 'paid' AND i.kind = 'physical'"),
    ];
    view('admin/orders', ['title' => 'Bestellungen', 'orders' => $orders, 'status' => $status, 'counts' => $counts]);
    return;
}

// ── Forum-Kategorien ──────────────────────────────────────────────────────
if ($sub === 'forum') {
    if (is_post()) {
        csrf_check();
        $do = $_POST['do'] ?? '';
        if ($do === 'save') {
            foreach ((array)($_POST['cat'] ?? []) as $cid => $c) {
                q('UPDATE forum_categories SET title = ?, description = ?, sort = ? WHERE id = ?', [trim($c['title']), trim($c['description']), (int)$c['sort'], (int)$cid]);
            }
            if (trim((string)($_POST['new_title'] ?? '')) !== '') {
                $slug = slugify($_POST['new_title']);
                while (q_val('SELECT 1 FROM forum_categories WHERE slug = ?', [$slug])) $slug .= '-2';
                q('INSERT INTO forum_categories (title, slug, description, sort) VALUES (?, ?, ?, ?)',
                    [trim($_POST['new_title']), $slug, trim((string)$_POST['new_description']), (int)q_val('SELECT COALESCE(MAX(sort),0)+1 FROM forum_categories')]);
            }
            flash('success', 'Gespeichert.');
        }
        if ($do === 'delete') {
            $cid = (int)$_POST['cat_id'];
            if ((int)q_val('SELECT COUNT(*) FROM forum_threads WHERE category_id = ?', [$cid]) > 0) {
                flash('error', 'Kategorie enthält noch Themen – bitte zuerst verschieben oder löschen.');
            } else {
                q('DELETE FROM forum_categories WHERE id = ?', [$cid]);
                flash('success', 'Kategorie gelöscht.');
            }
        }
        redirect(url('admin/forum'));
    }
    $cats = q_all('SELECT c.*, (SELECT COUNT(*) FROM forum_threads t WHERE t.category_id = c.id) AS threads FROM forum_categories c ORDER BY sort, id');
    view('admin/forum', ['title' => 'Forum-Kategorien', 'cats' => $cats]);
    return;
}

// ── Benutzer ──────────────────────────────────────────────────────────────
if ($sub === 'users') {
    if (is_post()) {
        csrf_check();
        $uid = (int)$_POST['user_id'];
        if ($uid === (int)$admin['id']) {
            flash('error', 'Du kannst dich nicht selbst ändern.');
        } else {
            switch ($_POST['do'] ?? '') {
                case 'ban':   q('UPDATE users SET banned = 1 - banned WHERE id = ?', [$uid]); break;
                case 'admin': q("UPDATE users SET role = CASE role WHEN 'admin' THEN 'user' ELSE 'admin' END WHERE id = ?", [$uid]); break;
                case 'delete': q('DELETE FROM users WHERE id = ?', [$uid]); break;
            }
            flash('success', 'Benutzer aktualisiert.');
        }
        redirect(url('admin/users', ['q' => $_GET['q'] ?? '']));
    }
    $search = trim((string)($_GET['q'] ?? ''));
    $users = q_all('SELECT u.*, (SELECT COUNT(*) FROM forum_posts p WHERE p.user_id = u.id) AS posts,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status IN (\'paid\',\'shipped\')) AS purchases
        FROM users u WHERE (? = \'\' OR username LIKE ? OR email LIKE ?) ORDER BY u.id DESC LIMIT 300', [$search, "%$search%", "%$search%"]);
    view('admin/users', ['title' => 'Benutzer', 'users' => $users, 'search' => $search]);
    return;
}

// ── Seiten (Impressum etc.) ───────────────────────────────────────────────
if ($sub === 'pages') {
    $slug = $parts[2] ?? '';
    if ($slug !== '') {
        $page = q_one('SELECT * FROM pages WHERE slug = ?', [$slug]);
        if (is_post()) {
            csrf_check();
            if (($_POST['do'] ?? '') === 'delete' && $page && !in_array($slug, ['impressum', 'datenschutz'], true)) {
                q('DELETE FROM pages WHERE slug = ?', [$slug]);
                redirect(url('admin/pages'));
            }
            $newSlug = $page ? $slug : slugify((string)(($_POST['slug'] ?? '') ?: ($_POST['title'] ?? '')));
            q("INSERT INTO pages (slug, title, body, updated_at) VALUES (?, ?, ?, datetime('now','localtime'))
               ON CONFLICT(slug) DO UPDATE SET title = excluded.title, body = excluded.body, updated_at = excluded.updated_at",
                [$newSlug, trim((string)$_POST['title']), (string)$_POST['body']]);
            flash('success', 'Seite gespeichert.');
            redirect(url('admin/pages/' . $newSlug));
        }
        view('admin/page_edit', ['title' => 'Seite bearbeiten', 'page' => $page, 'slug' => $slug]);
        return;
    }
    view('admin/pages', ['title' => 'Seiten', 'pages' => q_all('SELECT slug, title, updated_at FROM pages ORDER BY title')]);
    return;
}

// ── System-Update ─────────────────────────────────────────────────────────
if ($sub === 'update') {
    require APP . '/updater.php';
    if (is_post()) {
        csrf_check();
        header('Content-Type: application/json');
        set_time_limit(300);
        $res = match ($_POST['do'] ?? '') {
            'check'  => updater_check(),
            'update' => updater_run(),
            'backup' => updater_backup_db(),
            default  => ['success' => false, 'error' => 'Unbekannte Aktion'],
        };
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if (($_GET['dl'] ?? '') !== '') {
        // Backup herunterladen
        $name = basename((string)$_GET['dl']);
        $path = STORAGE . '/backups/' . $name;
        if (!preg_match('/^[\w.\-]+\.(sqlite|zip)$/', $name) || !is_file($path)) not_found();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
    $backups = array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)],
        glob(STORAGE . '/backups/*.{sqlite,zip}', GLOB_BRACE) ?: []);
    usort($backups, fn($a, $b) => $b['time'] <=> $a['time']);
    view('admin/update', ['title' => 'System-Update', 'backups' => $backups, 'env' => updater_env_check(),
        'changelog' => (string)@file_get_contents(ROOT . '/docs/changelog.md')]);
    return;
}

not_found();
