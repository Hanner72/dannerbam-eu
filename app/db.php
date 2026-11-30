<?php
/**
 * SQLite-Datenbank + versionierte Migrationen.
 *
 * Neue Schemaänderungen NUR als neuen Eintrag am Ende von migrations() anhängen –
 * nie bestehende Einträge ändern. migrate() läuft bei jedem Request (billig: ein SELECT)
 * und automatisch nach jedem Update.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $dir = STORAGE . '/db';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $file = $dir . '/' . basename((string)config('db_file', 'site.sqlite'));

    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    migrate($pdo);
    return $pdo;
}

function db_path(): string
{
    return STORAGE . '/db/' . basename((string)config('db_file', 'site.sqlite'));
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function q_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function q_val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function migrations(): array
{
    return [
        // 1 – Grundschema
        1 => <<<SQL
            CREATE TABLE settings (
                key   TEXT PRIMARY KEY,
                value TEXT
            );
            CREATE TABLE users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
                email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                role          TEXT NOT NULL DEFAULT 'user',
                banned        INTEGER NOT NULL DEFAULT 0,
                created_at    TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                last_login    TEXT
            );
            CREATE TABLE forum_categories (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                title       TEXT NOT NULL,
                slug        TEXT NOT NULL UNIQUE,
                description TEXT,
                sort        INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE forum_threads (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id  INTEGER NOT NULL REFERENCES forum_categories(id) ON DELETE CASCADE,
                user_id      INTEGER REFERENCES users(id) ON DELETE SET NULL,
                title        TEXT NOT NULL,
                pinned       INTEGER NOT NULL DEFAULT 0,
                locked       INTEGER NOT NULL DEFAULT 0,
                views        INTEGER NOT NULL DEFAULT 0,
                reply_count  INTEGER NOT NULL DEFAULT 0,
                created_at   TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                last_post_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                last_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL
            );
            CREATE INDEX idx_threads_cat ON forum_threads(category_id, pinned DESC, last_post_at DESC);
            CREATE TABLE forum_posts (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                thread_id  INTEGER NOT NULL REFERENCES forum_threads(id) ON DELETE CASCADE,
                user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
                body       TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                edited_at  TEXT
            );
            CREATE INDEX idx_posts_thread ON forum_posts(thread_id, id);
            CREATE TABLE products (
                id              INTEGER PRIMARY KEY AUTOINCREMENT,
                slug            TEXT NOT NULL UNIQUE,
                title           TEXT NOT NULL,
                type            TEXT NOT NULL DEFAULT '3d',
                summary         TEXT,
                description     TEXT,
                price_cents     INTEGER NOT NULL DEFAULT 0,
                version         TEXT,
                license         TEXT,
                tags            TEXT,
                youtube_id      TEXT,
                published       INTEGER NOT NULL DEFAULT 0,
                featured        INTEGER NOT NULL DEFAULT 0,
                cover_image     TEXT,
                downloads_count INTEGER NOT NULL DEFAULT 0,
                created_at      TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                updated_at      TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE TABLE product_files (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id    INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
                label         TEXT,
                original_name TEXT NOT NULL,
                stored_name   TEXT NOT NULL,
                size          INTEGER NOT NULL DEFAULT 0,
                is_preview    INTEGER NOT NULL DEFAULT 0,
                sort          INTEGER NOT NULL DEFAULT 0,
                created_at    TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE TABLE product_images (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
                stored_name TEXT NOT NULL,
                sort        INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE orders (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
                price_cents INTEGER NOT NULL,
                reference   TEXT NOT NULL UNIQUE,
                status      TEXT NOT NULL DEFAULT 'pending',
                created_at  TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                paid_at     TEXT
            );
            CREATE TABLE download_log (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                product_id INTEGER,
                file_id    INTEGER,
                user_id    INTEGER,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE TABLE pages (
                slug       TEXT PRIMARY KEY,
                title      TEXT NOT NULL,
                body       TEXT,
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE TABLE login_attempts (
                ip         TEXT NOT NULL,
                created_at INTEGER NOT NULL
            );
            INSERT INTO forum_categories (title, slug, description, sort) VALUES
                ('Ankündigungen', 'ankuendigungen', 'News rund um den Kanal und die Seite', 1),
                ('3D-Druck', '3d-druck', 'Drucker, Slicer, Filamente, Konstruktionen', 2),
                ('Software', 'software', 'Fragen und Feedback zu den Tools aus dem Shop', 3),
                ('Plauderecke', 'plauderecke', 'Alles andere', 4);
            INSERT INTO pages (slug, title, body) VALUES
                ('impressum', 'Impressum', '## Impressum\n\nAngaben gemäß § 5 ECG / § 25 MedienG:\n\n**Name**\nAdresse\nE-Mail: ...\n\n*Bitte im Adminbereich unter „Seiten“ ausfüllen.*'),
                ('datenschutz', 'Datenschutz', '## Datenschutzerklärung\n\n*Bitte im Adminbereich unter „Seiten“ ausfüllen.*\n\nDiese Seite setzt nur ein technisch notwendiges Session-Cookie. YouTube- und Instagram-Inhalte werden erst nach Klick geladen (2-Klick-Lösung).'),
                ('about', 'Über mich', '## Servus!\n\nHier steht etwas über dannerbam_tv. *Im Adminbereich unter „Seiten“ bearbeiten.*');
            SQL,

        // 2 – Logo-Design: alte Standard-Akzentfarbe entfernen (sonst überschreibt sie das Logo-Orange)
        2 => "UPDATE settings SET value = '' WHERE key = 'accent_color' AND lower(value) IN ('#ff6a2b', '#ff6700')",
    ];
}

function migrate(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_version (version INTEGER NOT NULL)');
    $current = (int)$pdo->query('SELECT COALESCE(MAX(version),0) FROM schema_version')->fetchColumn();
    foreach (migrations() as $ver => $sql) {
        if ($ver <= $current) continue;
        $pdo->beginTransaction();
        try {
            if (is_callable($sql)) {
                $sql($pdo);
            } else {
                $pdo->exec($sql);
            }
            $pdo->prepare('INSERT INTO schema_version (version) VALUES (?)')->execute([$ver]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw new RuntimeException("Migration $ver fehlgeschlagen: " . $e->getMessage(), 0, $e);
        }
    }
}

// ── Settings ──────────────────────────────────────────────────────────────
function setting(?string $key = null, $default = '')
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q_all('SELECT key, value FROM settings') as $r) $cache[$r['key']] = $r['value'];
    }
    if ($key === null) return $cache;
    return ($cache[$key] ?? '') !== '' ? $cache[$key] : $default;
}

function setting_set(string $key, ?string $value): void
{
    q('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}
