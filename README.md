# dannerbam.eu

Website für den YouTube-Kanal und Instagram-Feed **dannerbam_tv** – mit Videos, Forum und
Shop/Downloads (Software & 3D-Druck-Konstruktionen inkl. 3D-Viewer).

**Stack:** PHP ≥ 8.1, SQLite, kein Framework, keine Build-Tools. Läuft auf jedem Shared-Hosting
mit PHP + PDO-SQLite.

## Struktur

```
index.php            Front-Controller (Routing über ?r=… oder schöne URLs per .htaccess)
install.php          Erstinstallation (sperrt sich nach erfolgreicher Installation)
webhook.php          GitHub-Webhook → automatisches Update bei jedem Push
app/
  bootstrap.php      Konfiguration, Session, Wartungsmodus
  db.php             SQLite + versionierte Migrationen
  updater.php        Update aus GitHub (Backup → Download → Kopieren → Aufräumen)
  controllers/       Ein Controller je Bereich (home, shop, forum, account, admin …)
  views/             PHP-Templates
assets/              CSS, JS, Icons, three.js (selbst gehostet)
docs/changelog.md    Changelog – bestimmt die Versionsnummer!
storage/             (nicht im Repo) Datenbank, geschützte Downloads, Backups, Cache, Logs
media/               (nicht im Repo) öffentliche Uploads (Bilder)
config.php           (nicht im Repo) wird von install.php erzeugt
tools/               Deploy-Skript für die FTP-Erstinstallation
```

## Erstinstallation (FTP)

1. `tools/ftp.env.example` nach `tools/ftp.env` kopieren und FTP-Zugangsdaten eintragen.
2. `tools/ftp-deploy.sh` ausführen – lädt alle Programmdateien hoch (ohne config/storage/media).
3. `https://dannerbam.eu/install.php` aufrufen, Admin-Konto anlegen.
4. Im Admin unter **Einstellungen** YouTube-Kanal-ID, Instagram usw. eintragen,
   unter **Seiten** Impressum und Datenschutz ausfüllen.

## Entwickeln & Updaten

1. Lokal ändern und testen (`http://localhost/dannerbam-eu/`).
2. Neuen Abschnitt `## [X.Y.Z] - Datum` oben in `docs/changelog.md` eintragen.
3. Commit + `git push` auf `main`.
4. Live-Seite aktualisieren:
   - **manuell:** Admin → System-Update → „Nach Updates suchen“ → „Jetzt aktualisieren“, oder
   - **automatisch:** GitHub-Webhook einrichten (Repo → Settings → Webhooks):
     Payload URL `https://dannerbam.eu/webhook.php`, Content type `application/json`,
     Secret = `update.webhook_secret` aus der `config.php` auf dem Server, Event „push“.

Der Updater sichert vorher Datenbank und Code nach `storage/backups/`, setzt kurz den
Wartungsmodus und lässt `config.php`, `storage/` und `media/` unangetastet.

### Datenbank-Änderungen

Neue Migration in `app/db.php` → `migrations()` **am Ende anhängen** (nächste Nummer).
Bestehende Migrationen nie ändern. Migrationen laufen automatisch beim nächsten Seitenaufruf.

### Privates Repository

Bei privatem Repo in der Server-`config.php` unter `update.token` einen Fine-grained
Personal Access Token mit Leserecht auf „Contents“ eintragen.

## Shop / Zahlung

Gratisprodukte sind direkt downloadbar. Bei kostenpflichtigen Produkten legt der Kunde eine
Bestellung an und bekommt die Zahlungsinfos (Überweisung / PayPal.me). Nach Zahlungseingang
im Admin unter **Bestellungen** „Als bezahlt markieren“ → Downloads sind freigeschaltet und der
Kunde erhält eine E-Mail.

**3D-Viewer:** STL/OBJ/3MF/GLB-Dateien als „Vorschau“ markieren, damit sie auch bei
Bezahlprodukten im Viewer angezeigt werden (Tipp: eigene, vereinfachte Vorschau-Datei
hochladen, wenn das Originalmodell nicht frei verfügbar sein soll).
