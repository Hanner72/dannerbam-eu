<?php
function user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? q_one('SELECT * FROM users WHERE id = ? AND banned = 0', [$id]) : null;
    if ($id && !$u) unset($_SESSION['uid']);
    return $u;
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        flash('info', 'Bitte melde dich an.');
        redirect(url('login', ['next' => $_SERVER['REQUEST_URI'] ?? '']));
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') forbidden('Nur für Administratoren.');
    return $u;
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q("UPDATE users SET last_login = datetime('now','localtime') WHERE id = ?", [$u['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Einfache Brute-Force-Bremse: max. 8 Fehlversuche / 15 Min pro IP */
function login_throttled(): bool
{
    q('DELETE FROM login_attempts WHERE created_at < ?', [time() - 900]);
    return (int)q_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [client_ip()]) >= 8;
}

function login_failed(): void
{
    q('INSERT INTO login_attempts (ip, created_at) VALUES (?, ?)', [client_ip(), time()]);
}

/** Darf der Nutzer die Dateien des Produkts herunterladen? */
function can_download(array $product, ?array $u): bool
{
    if ((int)$product['price_cents'] === 0) return true;
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    return (bool)q_val("SELECT 1 FROM orders WHERE user_id = ? AND product_id = ? AND status = 'paid'", [$u['id'], $product['id']]);
}
