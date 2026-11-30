<?php
/** @var array $parts */
const FORUM_PER_PAGE = 20;

$action = $parts[1] ?? '';
$u = user();

function forum_rate_limited(array $u): bool
{
    if ($u['role'] === 'admin') return false;
    $last = q_val('SELECT MAX(created_at) FROM forum_posts WHERE user_id = ?', [$u['id']]);
    return $last && strtotime($last) > time() - 20;
}

function forum_validate_body(string $body): ?string
{
    $len = mb_strlen(trim($body));
    if ($len < 2) return 'Der Beitrag ist zu kurz.';
    if ($len > 20000) return 'Der Beitrag ist zu lang (max. 20.000 Zeichen).';
    return null;
}

function forum_touch_thread(int $threadId): void
{
    $last = q_one('SELECT user_id, created_at FROM forum_posts WHERE thread_id = ? ORDER BY id DESC LIMIT 1', [$threadId]);
    $count = (int)q_val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$threadId]);
    if ($last) {
        q('UPDATE forum_threads SET reply_count = ?, last_post_at = ?, last_user_id = ? WHERE id = ?',
            [max(0, $count - 1), $last['created_at'], $last['user_id'], $threadId]);
    }
}

// ── Markdown-Vorschau (für den Editor) ────────────────────────────────────
if ($action === 'preview' && is_post()) {
    csrf_check();
    require_login();
    header('Content-Type: text/html; charset=utf-8');
    echo md(mb_substr((string)($_POST['body'] ?? ''), 0, 50000));
    exit;
}

// ── Neues Thema ───────────────────────────────────────────────────────────
if ($action === 'new') {
    $u = require_login();
    $cat = q_one('SELECT * FROM forum_categories WHERE slug = ?', [$parts[2] ?? '']);
    if (!$cat) not_found();
    if ($cat['slug'] === 'ankuendigungen' && !is_admin()) forbidden('Nur Admins können hier Themen erstellen.');
    $errors = [];
    $titleIn = trim((string)($_POST['title'] ?? ''));
    $body = (string)($_POST['body'] ?? '');
    if (is_post()) {
        csrf_check();
        if (mb_strlen($titleIn) < 3 || mb_strlen($titleIn) > 150) $errors[] = 'Titel muss 3–150 Zeichen lang sein.';
        if ($err = forum_validate_body($body)) $errors[] = $err;
        if (forum_rate_limited($u)) $errors[] = 'Bitte warte kurz, bevor du erneut postest.';
        if (!$errors) {
            db()->beginTransaction();
            q('INSERT INTO forum_threads (category_id, user_id, title, last_user_id) VALUES (?, ?, ?, ?)', [$cat['id'], $u['id'], $titleIn, $u['id']]);
            $tid = (int)db()->lastInsertId();
            q('INSERT INTO forum_posts (thread_id, user_id, body) VALUES (?, ?, ?)', [$tid, $u['id'], $body]);
            db()->commit();
            if (!is_admin()) notify_admin('Neues Forenthema: ' . $titleIn, "{$u['username']} in {$cat['title']}:\n\n" . excerpt($body, 500));
            redirect(url('forum/t/' . $tid));
        }
    }
    view('forum_form', ['title' => 'Neues Thema', 'cat' => $cat, 'errors' => $errors, 'titleIn' => $titleIn, 'body' => $body, 'mode' => 'new']);
    return;
}

// ── Antworten ─────────────────────────────────────────────────────────────
if ($action === 'reply' && is_post()) {
    csrf_check();
    $u = require_login();
    $t = q_one('SELECT * FROM forum_threads WHERE id = ?', [(int)($parts[2] ?? 0)]);
    if (!$t) not_found();
    if ($t['locked'] && !is_admin()) forbidden('Dieses Thema ist geschlossen.');
    $body = (string)($_POST['body'] ?? '');
    if ($err = forum_validate_body($body)) {
        flash('error', $err);
    } elseif (forum_rate_limited($u)) {
        flash('error', 'Bitte warte kurz, bevor du erneut postest.');
    } else {
        q('INSERT INTO forum_posts (thread_id, user_id, body) VALUES (?, ?, ?)', [$t['id'], $u['id'], $body]);
        $pid = (int)db()->lastInsertId();
        forum_touch_thread((int)$t['id']);
        $count = (int)q_val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$t['id']]);
        redirect(url('forum/t/' . $t['id'], ['page' => (int)ceil($count / FORUM_PER_PAGE)]) . '#p' . $pid);
    }
    redirect(url('forum/t/' . $t['id']));
}

// ── Beitrag bearbeiten ────────────────────────────────────────────────────
if ($action === 'edit') {
    $u = require_login();
    $post = q_one('SELECT p.*, t.title AS thread_title, t.id AS tid FROM forum_posts p JOIN forum_threads t ON t.id = p.thread_id WHERE p.id = ?', [(int)($parts[2] ?? 0)]);
    if (!$post) not_found();
    if ((int)$post['user_id'] !== (int)$u['id'] && !is_admin()) forbidden();
    $isFirst = (int)q_val('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$post['tid']]) === (int)$post['id'];
    $errors = [];
    $body = (string)($_POST['body'] ?? $post['body']);
    $titleIn = trim((string)($_POST['title'] ?? $post['thread_title']));
    if (is_post()) {
        csrf_check();
        if ($err = forum_validate_body($body)) $errors[] = $err;
        if ($isFirst && (mb_strlen($titleIn) < 3 || mb_strlen($titleIn) > 150)) $errors[] = 'Titel muss 3–150 Zeichen lang sein.';
        if (!$errors) {
            q("UPDATE forum_posts SET body = ?, edited_at = datetime('now','localtime') WHERE id = ?", [$body, $post['id']]);
            if ($isFirst) q('UPDATE forum_threads SET title = ? WHERE id = ?', [$titleIn, $post['tid']]);
            redirect(url('forum/t/' . $post['tid']) . '#p' . $post['id']);
        }
    }
    view('forum_form', ['title' => 'Beitrag bearbeiten', 'post' => $post, 'errors' => $errors, 'body' => $body,
        'titleIn' => $titleIn, 'mode' => $isFirst ? 'edit_first' : 'edit']);
    return;
}

// ── Beitrag löschen ───────────────────────────────────────────────────────
if ($action === 'delete' && is_post()) {
    csrf_check();
    $u = require_login();
    $post = q_one('SELECT * FROM forum_posts WHERE id = ?', [(int)($parts[2] ?? 0)]);
    if (!$post) not_found();
    if ((int)$post['user_id'] !== (int)$u['id'] && !is_admin()) forbidden();
    $tid = (int)$post['thread_id'];
    $isFirst = (int)q_val('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$tid]) === (int)$post['id'];
    if ($isFirst) {
        $replies = (int)q_val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$tid]) - 1;
        if ($replies > 0 && !is_admin()) {
            flash('error', 'Der erste Beitrag eines Themas mit Antworten kann nur von Admins gelöscht werden.');
            redirect(url('forum/t/' . $tid));
        }
        $cat = q_val('SELECT c.slug FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id WHERE t.id = ?', [$tid]);
        q('DELETE FROM forum_threads WHERE id = ?', [$tid]);
        flash('success', 'Thema gelöscht.');
        redirect(url('forum/c/' . $cat));
    }
    q('DELETE FROM forum_posts WHERE id = ?', [$post['id']]);
    forum_touch_thread($tid);
    flash('success', 'Beitrag gelöscht.');
    redirect(url('forum/t/' . $tid));
}

// ── Moderation ────────────────────────────────────────────────────────────
if ($action === 'mod' && is_post()) {
    csrf_check();
    require_admin();
    $t = q_one('SELECT * FROM forum_threads WHERE id = ?', [(int)($parts[2] ?? 0)]);
    if (!$t) not_found();
    switch ($_POST['do'] ?? '') {
        case 'pin':  q('UPDATE forum_threads SET pinned = 1 - pinned WHERE id = ?', [$t['id']]); break;
        case 'lock': q('UPDATE forum_threads SET locked = 1 - locked WHERE id = ?', [$t['id']]); break;
        case 'move':
            $cid = (int)($_POST['category_id'] ?? 0);
            if (q_val('SELECT 1 FROM forum_categories WHERE id = ?', [$cid])) q('UPDATE forum_threads SET category_id = ? WHERE id = ?', [$cid, $t['id']]);
            break;
    }
    redirect(url('forum/t/' . $t['id']));
}

// ── Thema anzeigen ────────────────────────────────────────────────────────
if ($action === 't') {
    $t = q_one('SELECT t.*, c.title AS cat_title, c.slug AS cat_slug FROM forum_threads t JOIN forum_categories c ON c.id = t.category_id WHERE t.id = ?', [(int)($parts[2] ?? 0)]);
    if (!$t) not_found('Thema nicht gefunden.');
    $seen = $_SESSION['seen_threads'] ?? [];
    if (!in_array($t['id'], $seen)) {
        q('UPDATE forum_threads SET views = views + 1 WHERE id = ?', [$t['id']]);
        $_SESSION['seen_threads'] = array_slice(array_merge($seen, [$t['id']]), -200);
    }
    $total = (int)q_val('SELECT COUNT(*) FROM forum_posts WHERE thread_id = ?', [$t['id']]);
    $pages = max(1, (int)ceil($total / FORUM_PER_PAGE));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    $posts = q_all('SELECT p.*, u.username, u.role, u.created_at AS user_since,
            (SELECT COUNT(*) FROM forum_posts x WHERE x.user_id = p.user_id) AS user_posts
        FROM forum_posts p LEFT JOIN users u ON u.id = p.user_id
        WHERE p.thread_id = ? ORDER BY p.id LIMIT ? OFFSET ?', [$t['id'], FORUM_PER_PAGE, ($page - 1) * FORUM_PER_PAGE]);
    $firstId = (int)q_val('SELECT MIN(id) FROM forum_posts WHERE thread_id = ?', [$t['id']]);
    $cats = is_admin() ? q_all('SELECT id, title FROM forum_categories ORDER BY sort') : [];
    view('forum_thread', ['title' => $t['title'], 't' => $t, 'posts' => $posts, 'page' => $page, 'pages' => $pages, 'firstId' => $firstId, 'cats' => $cats]);
    return;
}

// ── Kategorie ─────────────────────────────────────────────────────────────
if ($action === 'c') {
    $cat = q_one('SELECT * FROM forum_categories WHERE slug = ?', [$parts[2] ?? '']);
    if (!$cat) not_found();
    $total = (int)q_val('SELECT COUNT(*) FROM forum_threads WHERE category_id = ?', [$cat['id']]);
    $pages = max(1, (int)ceil($total / FORUM_PER_PAGE));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    $threads = q_all('SELECT t.*, u.username AS author, lu.username AS last_user FROM forum_threads t
        LEFT JOIN users u ON u.id = t.user_id LEFT JOIN users lu ON lu.id = t.last_user_id
        WHERE t.category_id = ? ORDER BY t.pinned DESC, t.last_post_at DESC LIMIT ? OFFSET ?',
        [$cat['id'], FORUM_PER_PAGE, ($page - 1) * FORUM_PER_PAGE]);
    view('forum_category', ['title' => $cat['title'], 'cat' => $cat, 'threads' => $threads, 'page' => $page, 'pages' => $pages]);
    return;
}

if ($action !== '') not_found();

// ── Übersicht ─────────────────────────────────────────────────────────────
$cats = q_all('SELECT c.*,
        (SELECT COUNT(*) FROM forum_threads t WHERE t.category_id = c.id) AS thread_count,
        (SELECT COUNT(*) FROM forum_posts p JOIN forum_threads t ON t.id = p.thread_id WHERE t.category_id = c.id) AS post_count
    FROM forum_categories c ORDER BY c.sort, c.id');
foreach ($cats as &$c) {
    $c['last'] = q_one('SELECT t.id, t.title, t.last_post_at, u.username FROM forum_threads t LEFT JOIN users u ON u.id = t.last_user_id
        WHERE t.category_id = ? ORDER BY t.last_post_at DESC LIMIT 1', [$c['id']]);
}
unset($c);
$stats = [
    'users'   => (int)q_val('SELECT COUNT(*) FROM users'),
    'threads' => (int)q_val('SELECT COUNT(*) FROM forum_threads'),
    'posts'   => (int)q_val('SELECT COUNT(*) FROM forum_posts'),
    'newest'  => q_val('SELECT username FROM users ORDER BY id DESC LIMIT 1'),
];
view('forum_index', ['title' => 'Forum', 'cats' => $cats, 'stats' => $stats]);
