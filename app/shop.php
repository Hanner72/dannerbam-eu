<?php
/**
 * Shop-Logik: Varianten, Download-Berechtigungen, Warenkorb, Versand, Bestellungen.
 *
 * Varianten-Arten:
 *   download – schaltet Dateien frei (alle oder nur die in variant_files verknüpften)
 *   physical – gedrucktes/fertiges Teil, wird versendet (Lieferadresse + Versandkosten)
 * Produkte ohne Varianten verhalten sich wie früher: ein Preis, Download aller Dateien.
 */

function variant_kinds(): array
{
    return ['download' => 'Download (3D-Dateien)', 'physical' => 'Gedrucktes Teil'];
}

function order_statuses(): array
{
    return ['pending' => 'Zahlung offen', 'paid' => 'Bezahlt', 'shipped' => 'Versendet', 'cancelled' => 'Storniert'];
}

function product_variants(int $productId, bool $activeOnly = true): array
{
    return q_all('SELECT * FROM product_variants WHERE product_id = ?' . ($activeOnly ? ' AND active = 1' : '') . ' ORDER BY sort, id', [$productId]);
}

/** Preis-Infos für Karten/Listen: niedrigster Preis, welche Arten verfügbar sind */
function product_price_info(array $p): array
{
    static $cache = [];
    if (isset($cache[$p['id']])) return $cache[$p['id']];
    $vs = product_variants((int)$p['id']);
    if (!$vs) {
        return $cache[$p['id']] = ['min' => (int)$p['price_cents'], 'from' => false, 'download' => true, 'physical' => false, 'variants' => 0];
    }
    $prices = array_map(fn($v) => (int)$v['price_cents'], $vs);
    $kinds = array_column($vs, 'kind');
    return $cache[$p['id']] = [
        'min'      => min($prices),
        'from'     => count(array_unique($prices)) > 1,
        'download' => in_array('download', $kinds, true),
        'physical' => in_array('physical', $kinds, true),
        'variants' => count($vs),
    ];
}

function price_label(array $info): string
{
    if (!$info['from'] && $info['min'] === 0) return 'Gratis';
    return ($info['from'] ? 'ab ' : '') . ($info['min'] === 0 ? '0,00 €' : money($info['min']));
}

/**
 * Welche Dateien (IDs) darf der Nutzer herunterladen?
 * Gibt ['all' => bool, 'ids' => [fileId => true], 'any' => bool] zurück.
 */
function download_access(array $p, ?array $u): array
{
    $all = ['all' => true, 'ids' => [], 'any' => true];
    $none = ['all' => false, 'ids' => [], 'any' => false];
    if ($u && $u['role'] === 'admin') return $all;

    $variants = q_all("SELECT * FROM product_variants WHERE product_id = ? AND kind = 'download'", [$p['id']]);
    $paidItems = $u ? q_all("SELECT i.variant_id FROM order_items i JOIN orders o ON o.id = i.order_id
        WHERE o.user_id = ? AND i.product_id = ? AND i.kind = 'download' AND o.status IN ('paid','shipped')", [$u['id'], $p['id']]) : [];
    $paidVariantIds = array_flip(array_filter(array_map(fn($r) => (int)$r['variant_id'], $paidItems)));
    $paidWithoutVariant = (bool)array_filter($paidItems, fn($r) => $r['variant_id'] === null);

    if (!$variants) {
        if ((int)$p['price_cents'] === 0 || $paidItems) return $all;
        return $none;
    }
    if ($paidWithoutVariant) return $all; // Kauf aus der Zeit vor den Varianten

    $res = $none;
    foreach ($variants as $v) {
        $granted = ($v['active'] && (int)$v['price_cents'] === 0) || isset($paidVariantIds[(int)$v['id']]);
        if (!$granted) continue;
        $res['any'] = true;
        $fileIds = q_all('SELECT file_id FROM variant_files WHERE variant_id = ?', [$v['id']]);
        if (!$fileIds) return $all;
        foreach ($fileIds as $f) $res['ids'][(int)$f['file_id']] = true;
    }
    return $res;
}

function can_download_file(array $access, int $fileId): bool
{
    return $access['all'] || isset($access['ids'][$fileId]);
}

// ── Versand ───────────────────────────────────────────────────────────────
/** Einstellung "Name | Preis" je Zeile → [['name' => …, 'cents' => …], …] */
const DEFAULT_SHIPPING_METHODS = "Österreich | 4,90\nDeutschland & EU | 9,90\nSelbstabholung | 0";

function shipping_methods(): array
{
    $out = [];
    foreach (preg_split('/\R/', (string)setting('shipping_methods', DEFAULT_SHIPPING_METHODS)) as $line) {
        if (!str_contains($line, '|')) continue;
        [$name, $price] = array_map('trim', explode('|', $line, 2));
        if ($name === '') continue;
        $out[] = ['name' => $name, 'cents' => (int)round((float)str_replace(',', '.', $price) * 100)];
    }
    return $out ?: [['name' => 'Versand', 'cents' => 0]];
}

function shipping_for(array $method, int $itemsCents): int
{
    $free = (int)round((float)str_replace(',', '.', (string)setting('free_shipping_from', '0')) * 100);
    return ($free > 0 && $itemsCents >= $free) ? 0 : $method['cents'];
}

// ── Warenkorb (Session) ───────────────────────────────────────────────────
function cart_raw(): array
{
    return is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
}

function cart_key(int $productId, ?int $variantId): string
{
    return $productId . ':' . ($variantId ?? 0);
}

function cart_set(int $productId, ?int $variantId, int $qty): void
{
    $cart = cart_raw();
    $k = cart_key($productId, $variantId);
    if ($qty <= 0) unset($cart[$k]); else $cart[$k] = min($qty, 99);
    $_SESSION['cart'] = $cart;
}

function cart_count(): int
{
    return array_sum(cart_raw());
}

/**
 * Warenkorb auflösen und prüfen. Ungültige Positionen (Produkt offline, Variante gelöscht)
 * werden entfernt. Downloads haben immer Menge 1.
 */
function cart_items(): array
{
    $items = [];
    $changed = false;
    foreach (cart_raw() as $key => $qty) {
        [$pid, $vid] = array_map('intval', explode(':', (string)$key) + [1 => 0]);
        $p = q_one('SELECT * FROM products WHERE id = ? AND published = 1', [$pid]);
        $v = $vid ? q_one('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND active = 1', [$vid, $pid]) : null;
        if (!$p || ($vid && !$v) || (!$vid && product_variants($pid))) { $changed = true; continue; }
        $kind = $v['kind'] ?? 'download';
        $price = (int)($v['price_cents'] ?? $p['price_cents']);
        if ($kind === 'download') $qty = 1;
        if ($kind === 'physical' && $v['stock'] !== null) $qty = min($qty, max(0, (int)$v['stock']));
        if ($qty < 1) { $changed = true; continue; }
        $items[$key] = [
            'key' => $key, 'product' => $p, 'variant' => $v, 'kind' => $kind, 'qty' => (int)$qty,
            'price' => $price, 'sum' => $price * (int)$qty,
            'title' => $p['title'], 'variant_label' => $v['label'] ?? null, 'variant_description' => $v['description'] ?? '',
        ];
    }
    if ($changed) $_SESSION['cart'] = array_map(fn($i) => $i['qty'], $items);
    return $items;
}

function cart_needs_shipping(array $items): bool
{
    foreach ($items as $i) if ($i['kind'] === 'physical') return true;
    return false;
}

// ── Bestellung ────────────────────────────────────────────────────────────
/** Legt die Bestellung an, reduziert Lagerstände. Gibt die Bestell-ID zurück. */
function order_create(array $u, array $items, ?array $shipMethod, array $addr, string $note): int
{
    $itemsCents = array_sum(array_column($items, 'sum'));
    $shipCents = $shipMethod ? shipping_for($shipMethod, $itemsCents) : 0;
    $ref = 'DB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    db()->beginTransaction();
    try {
        q('INSERT INTO orders (user_id, reference, items_cents, shipping_cents, total_cents, shipping_method,
                ship_name, ship_street, ship_zip, ship_city, ship_country, note, status)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $u['id'], $ref, $itemsCents, $shipCents, $itemsCents + $shipCents, $shipMethod['name'] ?? null,
            $addr['name'] ?? null, $addr['street'] ?? null, $addr['zip'] ?? null, $addr['city'] ?? null, $addr['country'] ?? null,
            $note !== '' ? $note : null,
            // Reine Gratis-Bestellung (z.B. gratis gedrucktes Muster ohne Versand) gleich als bezahlt
            ($itemsCents + $shipCents) === 0 ? 'paid' : 'pending',
        ]);
        $oid = (int)db()->lastInsertId();
        foreach ($items as $i) {
            q('INSERT INTO order_items (order_id, product_id, variant_id, title, variant_label, kind, qty, price_cents) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$oid, $i['product']['id'], $i['variant']['id'] ?? null, $i['title'], $i['variant_label'], $i['kind'], $i['qty'], $i['price']]);
            if ($i['variant'] && $i['variant']['stock'] !== null) {
                q('UPDATE product_variants SET stock = MAX(0, stock - ?) WHERE id = ?', [$i['qty'], $i['variant']['id']]);
            }
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    return $oid;
}

/** Bei Stornierung Lagerstand zurückbuchen */
function order_restock(int $orderId): void
{
    foreach (q_all("SELECT variant_id, qty FROM order_items WHERE order_id = ? AND kind = 'physical' AND variant_id IS NOT NULL", [$orderId]) as $i) {
        q('UPDATE product_variants SET stock = stock + ? WHERE id = ? AND stock IS NOT NULL', [$i['qty'], $i['variant_id']]);
    }
}

function order_items(int $orderId): array
{
    return q_all('SELECT i.*, p.slug FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE i.order_id = ? ORDER BY i.id', [$orderId]);
}

function order_has_physical(int $orderId): bool
{
    return (bool)q_val("SELECT 1 FROM order_items WHERE order_id = ? AND kind = 'physical'", [$orderId]);
}

/** Textzusammenfassung für E-Mails */
function order_summary_text(array $o): string
{
    $lines = [];
    foreach (order_items((int)$o['id']) as $i) {
        $lines[] = sprintf('- %dx %s%s (%s) – %s', $i['qty'], $i['title'], $i['variant_label'] ? ' – ' . $i['variant_label'] : '',
            $i['kind'] === 'physical' ? 'gedruckt' : 'Download', money((int)$i['price_cents'] * (int)$i['qty']));
    }
    if ((int)$o['shipping_cents'] > 0 || $o['shipping_method']) $lines[] = '- Versand (' . $o['shipping_method'] . '): ' . money((int)$o['shipping_cents']);
    $lines[] = 'Summe: ' . ((int)$o['total_cents'] === 0 ? '0,00 €' : money((int)$o['total_cents']));
    if ($o['ship_name']) {
        $lines[] = "\nLieferadresse:\n{$o['ship_name']}\n{$o['ship_street']}\n{$o['ship_zip']} {$o['ship_city']}\n{$o['ship_country']}";
    }
    return implode("\n", $lines);
}

/** Absolute URL zu einer Route (für E-Mails) */
function abs_url(string $route = '', array $query = []): string
{
    return full_base_url() . substr(url($route, $query), strlen(base_url()));
}
