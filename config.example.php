<?php
/**
 * dannerbam.eu – Konfiguration
 *
 * Wird beim ersten Aufruf von install.php automatisch als config.php angelegt.
 * config.php ist in .gitignore und wird vom Updater NIE überschrieben.
 */
return [
    // Absoluter Basis-Pfad der Seite in der URL, z.B. '' für https://dannerbam.eu/
    // oder '/dannerbam-eu' für http://localhost/dannerbam-eu/. null = automatisch erkennen.
    'base_url'    => null,

    // true = schöne URLs (/forum/...) – benötigt mod_rewrite + .htaccess (AllowOverride)
    'pretty_urls' => false,

    // Name der SQLite-Datei in storage/db/ (zufälliger Name = Schutz, falls .htaccess nicht greift)
    'db_file'     => 'site.sqlite',

    // Geheimer Schlüssel (für Download-Tokens etc.) – wird bei Installation zufällig erzeugt
    'secret'      => 'CHANGE_ME',

    // GitHub-Repository für die Update-Funktion
    'update' => [
        'owner'  => 'Hanner72',
        'repo'   => 'dannerbam-eu',
        'branch' => 'main',
        'token'  => '', // nur nötig, wenn das Repository privat ist (Fine-grained Token, read-only "Contents")
        // Optional: Secret für GitHub-Webhook (webhook.php) → automatisches Update bei jedem Push.
        // Leer = Webhook deaktiviert.
        'webhook_secret' => '',
    ],

    // Fehler anzeigen (nur in Entwicklung!)
    'debug' => false,
];
