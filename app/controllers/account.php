<?php
/** @var array $parts */
$section = $parts[0];

/** Nur lokale Weiterleitungsziele erlauben */
function safe_next(?string $next): string
{
    $next = (string)$next;
    if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) return url('account');
    return $next;
}

if ($section === 'logout') {
    if (is_post()) { csrf_check(); logout_user(); flash('success', 'Du bist abgemeldet.'); }
    redirect(url());
}

if ($section === 'login') {
    if (user()) redirect(url('account'));
    $errors = [];
    $login = trim((string)($_POST['login'] ?? ''));
    if (is_post()) {
        csrf_check();
        if (login_throttled()) {
            $errors[] = 'Zu viele Fehlversuche. Bitte in 15 Minuten erneut versuchen.';
        } else {
            $u = q_one('SELECT * FROM users WHERE username = ? OR email = ?', [$login, $login]);
            if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
                if ($u['banned']) {
                    $errors[] = 'Dieses Konto ist gesperrt.';
                } else {
                    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
                    }
                    login_user($u);
                    flash('success', 'Willkommen zurück, ' . $u['username'] . '!');
                    redirect(safe_next($_POST['next'] ?? ''));
                }
            } else {
                login_failed();
                $errors[] = 'Benutzername/E-Mail oder Passwort falsch.';
            }
        }
    }
    view('login', ['title' => 'Anmelden', 'errors' => $errors, 'login' => $login, 'next' => $_POST['next'] ?? $_GET['next'] ?? '']);
    return;
}

if ($section === 'register') {
    if (user()) redirect(url('account'));
    if (setting('registration_open', '1') !== '1') {
        flash('info', 'Die Registrierung ist derzeit geschlossen.');
        redirect(url('login'));
    }
    $errors = [];
    $in = ['username' => trim((string)($_POST['username'] ?? '')), 'email' => trim((string)($_POST['email'] ?? ''))];
    if (is_post()) {
        csrf_check();
        // Honeypot + Mindestzeit gegen Bots
        if (!empty($_POST['website']) || (time() - (int)($_SESSION['reg_form_time'] ?? 0)) < 3) {
            $errors[] = 'Bitte versuche es erneut.';
        }
        if (!preg_match('/^[\p{L}\p{N}_.\-]{3,24}$/u', $in['username'])) $errors[] = 'Benutzername: 3–24 Zeichen (Buchstaben, Zahlen, _ . -).';
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Bitte gültige E-Mail-Adresse angeben.';
        $pw = (string)($_POST['password'] ?? '');
        if (mb_strlen($pw) < 8) $errors[] = 'Passwort muss mindestens 8 Zeichen lang sein.';
        if ($pw !== ($_POST['password2'] ?? '')) $errors[] = 'Passwörter stimmen nicht überein.';
        if (empty($_POST['privacy'])) $errors[] = 'Bitte die Datenschutzerklärung akzeptieren.';
        if (!$errors && q_val('SELECT 1 FROM users WHERE username = ? OR email = ?', [$in['username'], $in['email']])) {
            $errors[] = 'Benutzername oder E-Mail ist bereits vergeben.';
        }
        if (!$errors) {
            q('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)', [$in['username'], $in['email'], password_hash($pw, PASSWORD_DEFAULT)]);
            $u = q_one('SELECT * FROM users WHERE id = ?', [db()->lastInsertId()]);
            login_user($u);
            flash('success', 'Konto erstellt – willkommen, ' . $u['username'] . '!');
            redirect(url('account'));
        }
    }
    $_SESSION['reg_form_time'] = time();
    view('register', ['title' => 'Registrieren', 'errors' => $errors, 'in' => $in]);
    return;
}

// ── Mein Konto ────────────────────────────────────────────────────────────
$u = require_login();
$errors = [];
if (is_post()) {
    csrf_check();
    if (($_POST['do'] ?? '') === 'password') {
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) $errors[] = 'Aktuelles Passwort ist falsch.';
        elseif (mb_strlen((string)($_POST['new'] ?? '')) < 8) $errors[] = 'Neues Passwort muss mindestens 8 Zeichen lang sein.';
        elseif ($_POST['new'] !== ($_POST['new2'] ?? '')) $errors[] = 'Passwörter stimmen nicht überein.';
        else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]);
            flash('success', 'Passwort geändert.');
            redirect(url('account'));
        }
    }
    if (($_POST['do'] ?? '') === 'email') {
        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Ungültige E-Mail-Adresse.';
        elseif (q_val('SELECT 1 FROM users WHERE email = ? AND id != ?', [$email, $u['id']])) $errors[] = 'E-Mail wird bereits verwendet.';
        else {
            q('UPDATE users SET email = ? WHERE id = ?', [$email, $u['id']]);
            flash('success', 'E-Mail geändert.');
            redirect(url('account'));
        }
    }
    if (($_POST['do'] ?? '') === 'cancel_order') {
        q("UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'", [(int)$_POST['order_id'], $u['id']]);
        flash('success', 'Bestellung storniert.');
        redirect(url('account'));
    }
}
$orders = q_all("SELECT o.*, p.title, p.slug, p.cover_image FROM orders o JOIN products p ON p.id = o.product_id
    WHERE o.user_id = ? AND o.status != 'cancelled' ORDER BY o.id DESC", [$u['id']]);
$myThreads = q_all('SELECT id, title, last_post_at, reply_count FROM forum_threads WHERE user_id = ? ORDER BY last_post_at DESC LIMIT 10', [$u['id']]);
view('account', ['title' => 'Mein Konto', 'u' => $u, 'orders' => $orders, 'myThreads' => $myThreads, 'errors' => $errors]);
