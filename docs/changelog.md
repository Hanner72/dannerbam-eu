# Changelog

Neue Versionen oben eintragen. Die erste Zeile `## [X.Y.Z]` bestimmt die Versionsnummer
der Seite – der Updater vergleicht sie mit der installierten Version.

## [1.5.1] - 2026-12-02
### Geändert
- Aus SCAD erzeugte 3D-Vorschauen sind immer öffentliche Vorschau und werden **nie als Download** angeboten (auch nicht über den Vorschau-Schalter)
- Produktseite: Hinweis für Admins, welche 3D-Dateien normale Besucher im Viewer sehen

## [1.5.0] - 2026-12-02
### Neu
- **3D-Vorschau aus OpenSCAD-Dateien:** Im Admin bei einer `.scad`-Datei auf „3D erzeugen“ klicken – OpenSCAD läuft als WebAssembly im Browser (Manifold-Backend, Schrift DejaVu Sans für `text()`), die Farben aus `color()` bleiben erhalten. Ergebnis wird als kompakte GLB-Vorschau gespeichert und auf der Produktseite angezeigt (ohne Standardansicht-Einstellung automatisch als Startansicht)
- three.js: GLTFExporter ergänzt

## [1.4.0] - 2026-12-02
### Neu
- 3D-Viewer: **„Alle Teile“** – mehrteilige Modelle (mehrere STL/3MF/OBJ-Dateien) werden gemeinsam wie auf einer Druckplatte angezeigt, jedes Teil in eigener Farbe
- Produktseite: Umschalter **3D-Ansicht / Bilder**; im Admin pro Produkt wählbar, was standardmäßig gezeigt wird (Bild, alle Teile oder ein bestimmtes Modell)
- Der 3D-Viewer lädt Modelle erst, wenn er sichtbar ist (schneller, wenn ein Bild die Standardansicht ist)

## [1.3.0] - 2026-12-02
### Neu
- **Kurzbeschreibung je Produktvariante** (z.B. Maße, Material, Lieferumfang) – wird in der Variantenauswahl und im Warenkorb angezeigt
- Warenkorb: Mengen per **+ / −** ändern, wird automatisch gespeichert; Hinweis, wenn weniger Stück auf Lager sind

### Behoben
- Enter in einem Mengenfeld hat den ersten Artikel entfernt, statt die Menge zu speichern

## [1.2.3] - 2026-12-02
### Behoben
- Orange Buttons waren unsichtbar (nur bei Mouseover sichtbar): Beim Speichern der Einstellungen wurde eine leere Akzentfarbe als Schwarz übernommen. Das Formular zeigt jetzt das Logo-Orange als Standard, Schwarz wird ignoriert und bestehende Werte werden zurückgesetzt

## [1.2.2] - 2026-12-02
### Neu
- Vorlagen für **Impressum** (§ 5 ECG, § 14 UGB, § 25 MedienG) und **Datenschutzerklärung** (DSGVO/DSG/TKG 2021, passend zu den tatsächlichen Datenverarbeitungen der Seite) – werden nur in noch leere Platzhalter-Seiten eingesetzt

## [1.2.1] - 2026-12-02
### Neu
- Vorlagen für **AGB** und **Widerrufsbelehrung** (österreichisches Recht, Downloads + gedruckte Teile, inkl. Muster-Widerrufsformular) – werden nur in noch leere Platzhalter-Seiten eingesetzt
- Bestell-E-Mail enthält die nach § 7 Abs. 3 FAGG nötige Bestätigung der Zustimmung zum vorzeitigen Download

## [1.2.0] - 2026-12-02
### Neu
- **Produktvarianten:** beliebig viele Varianten je Produkt (z.B. Größen), jeweils mit eigenem Preis
- Variantenart **Download** (schaltet alle oder ausgewählte Dateien frei, 0 € = gratis) oder **Gedrucktes Teil** (Versand, optional mit Lagerstand)
- Produktseite mit Umschalter „3D-Dateien / Gedrucktes Teil“, Variantenauswahl und Menge
- **Warenkorb und Kasse** mit Lieferadresse, Versandarten (inkl. Selbstabholung), versandkostenfrei-Grenze, AGB-/Widerrufs-Bestätigung
- Bestellungen mit mehreren Positionen; Admin-Bestelldetail mit „Zahlung eingegangen“, „Versendet“ (Sendungsnummer) und Stornierung inkl. Lager-Rückbuchung
- E-Mails an Kunden bei Bestellung, Zahlungseingang und Versand
- Shop-Filter „Gedruckt erhältlich“, Preisanzeige „ab …“, Warenkorb-Symbol in der Kopfzeile
- Seiten „AGB“ und „Widerrufsbelehrung“ (bitte im Admin ausfüllen)

## [1.1.0] - 2026-11-30
### Design
- Komplettes Design an das dannerbam-Logo angepasst: Logo-Orange (#ff6700), Neongrün (#65ff2d) und Schwarz
- Logo in Kopfzeile, Fußzeile und groß im Startseiten-Hero; Favicon und App-Icon aus dem Logo
- Überschriften in der Techno-Schrift „Audiowide“ (selbst gehostet, OFL-Lizenz)
- Markenname zweifarbig wie im Logo (DANNER + BAM in Grün)
- Zweifarbige Akzentbalken, orange Buttons mit schwarzer Schrift, grüne Hervorhebungen

## [1.0.2] - 2026-11-30
### Neu
- Download-Dateien werden in Teilstücken hochgeladen → keine Größenbeschränkung mehr durch das PHP-Limit des Hosters
- Automatischer Wiederholversuch bei kurzen Verbindungsabbrüchen während des Uploads

## [1.0.1] - 2026-11-30
### Behoben
- Produkt-Uploads über dem Server-Limit schlugen ohne Fehlermeldung fehl – jetzt klare Meldung (auch vor dem Hochladen)
- Upload-Limit per `.user.ini` auf 512 MB angehoben
- Updater löscht nie mehr Dateien/Ordner, die nicht zur Website gehören (Installer schreibt kein Manifest mehr)

## [1.0.0] - 2026-11-30
### Neu
- Startseite mit neuestem YouTube-Video, Video-Raster, Instagram-Beiträgen und Forum-Aktivität
- Videos-Seite (YouTube-RSS, kein API-Key, 1 h Cache, Thumbnails lokal gecacht)
- Shop & Downloads für 3D-Druck-Konstruktionen und Software (gratis oder kostenpflichtig per Überweisung/PayPal.me)
- 3D-Viewer für STL, OBJ, 3MF, GLB/GLTF mit Maßen, Drahtgitter, Farbwahl und Vollbild
- Forum mit Kategorien, Themen, Antworten, Markdown, Moderation (Anpinnen, Schließen, Verschieben)
- Benutzerkonten mit Registrierung, Login-Schutz gegen Brute-Force, Bestellübersicht
- Adminbereich: Dashboard, Produkte, Bestellungen, Forum, Benutzer, Seiten, Einstellungen
- System-Update aus GitHub mit automatischem DB- und Code-Backup, optional per Webhook bei jedem Push
- DSGVO: 2-Klick-Lösung für YouTube/Instagram, three.js selbst gehostet, keine externen Fonts
