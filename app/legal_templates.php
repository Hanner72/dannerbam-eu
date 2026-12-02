<?php
/**
 * Vorlagen für AGB und Widerrufsbelehrung (österreichisches Recht, B2C-Onlineshop:
 * digitale Downloads + 3D-gedruckte Waren, Vorkasse).
 *
 * Werden per Migration nur in noch unbearbeitete Platzhalter-Seiten geschrieben.
 * Alles in [eckigen Klammern] muss im Admin unter „Seiten“ ersetzt werden.
 * Keine Rechtsberatung – vor Verwendung prüfen (lassen).
 */
return [

'agb' => <<<'MD'
# Allgemeine Geschäftsbedingungen

> **Vorlage** – bitte alle Angaben in [eckigen Klammern] ersetzen und diesen Hinweis anschließend löschen.

Stand: [TT.MM.JJJJ]

## 1. Geltungsbereich und Anbieter

Diese AGB gelten für alle Bestellungen über den Onlineshop auf dannerbam.eu.

Anbieter und Vertragspartner ist:
**[Vor- und Nachname bzw. Firmenname]**
[Straße Hausnummer], [PLZ Ort], Österreich
E-Mail: [E-Mail-Adresse]
[UID-Nummer: ATU… – falls vorhanden]

Der Shop richtet sich an Verbraucher und Unternehmer. Abweichende Bedingungen des Kunden gelten nur, wenn wir ihnen ausdrücklich schriftlich zustimmen.

## 2. Angebot und Produkte

Im Shop werden angeboten:

- **Digitale Inhalte (Downloads):** 3D-Konstruktionsdateien (z.B. STL, 3MF, STEP) und Software.
- **Waren:** im 3D-Druckverfahren hergestellte Teile, die versendet oder zur Abholung bereitgestellt werden.

Die Darstellung der Produkte im Shop ist kein rechtlich bindendes Angebot, sondern eine Aufforderung zur Bestellung. Abbildungen und 3D-Vorschauen können vom gelieferten Produkt geringfügig abweichen (siehe Punkt 8).

## 3. Vertragsabschluss

1. Für eine Bestellung ist ein Kundenkonto erforderlich.
2. Der Kunde legt Produkte in den Warenkorb, gibt an der Kasse ggf. Versandart und Lieferadresse an und gibt durch Klick auf „Zahlungspflichtig bestellen“ ein verbindliches Angebot ab. Vor dem Absenden kann der Kunde seine Angaben jederzeit prüfen und im Warenkorb korrigieren.
3. Der Vertrag kommt zustande, wenn wir die Bestellung per E-Mail bestätigen. Diese Bestellbestätigung enthält auch die Zahlungsinformationen.
4. Kostenlose Downloads können ohne Bestellung heruntergeladen werden; hierfür gelten die Nutzungsbedingungen in Punkt 7 sinngemäß.
5. Der Vertragstext wird von uns gespeichert. Der Kunde kann seine Bestellungen jederzeit unter „Mein Konto“ einsehen. Vertragssprache ist Deutsch.

## 4. Preise und Versandkosten

1. Alle Preise sind Endpreise in Euro. [Variante A: Alle Preise enthalten die gesetzliche Umsatzsteuer.] [Variante B: Umsatzsteuerbefreit – Kleinunternehmer gemäß § 6 Abs. 1 Z 27 UStG.]
2. Für Waren fallen zusätzlich Versandkosten an, die im Shop und an der Kasse vor Abschluss der Bestellung angezeigt werden. Bei Selbstabholung fallen keine Versandkosten an. [Ab einem Bestellwert von [Betrag] € erfolgt der Versand kostenfrei.]
3. Bei Lieferungen in Länder außerhalb der EU können Zölle und Abgaben anfallen, die der Kunde trägt.

## 5. Zahlung

1. Die Zahlung erfolgt per Vorauskasse durch Banküberweisung oder [PayPal]. Die Zahlungsdaten und der Verwendungszweck stehen in der Bestellbestätigung und unter „Mein Konto“.
2. Bitte den Rechnungsbetrag innerhalb von **[7] Tagen** nach Bestellung überweisen. Geht die Zahlung nicht innerhalb von [14] Tagen ein, können wir vom Vertrag zurücktreten; die Bestellung wird dann storniert.
3. Solange eine Bestellung noch nicht bezahlt ist, kann der Kunde sie unter „Mein Konto“ kostenlos stornieren.

## 6. Lieferung und Bereitstellung

1. **Downloads** werden nach Zahlungseingang im Kundenkonto und auf der Produktseite freigeschaltet. Der Kunde erhält eine Benachrichtigung per E-Mail.
2. **Gedruckte Teile** werden in der Regel nach Zahlungseingang hergestellt. Die Lieferzeit beträgt, soweit beim Produkt nicht anders angegeben, ca. **[5–10] Werktage** ab Zahlungseingang zuzüglich der Versanddauer. Lieferung in folgende Länder: [Österreich, Deutschland und andere EU-Staaten].
3. Bei Selbstabholung informieren wir den Kunden per E-Mail, sobald die Ware abholbereit ist. Abholadresse: [Adresse / nach Vereinbarung].
4. Ist ein Produkt nicht mehr verfügbar, informieren wir den Kunden unverzüglich und erstatten bereits geleistete Zahlungen.
5. Die Gefahr geht bei Verbrauchern erst mit Übergabe der Ware an den Kunden auf diesen über.

## 7. Nutzungsrechte an digitalen Inhalten

1. Mit dem Kauf bzw. kostenlosen Download erhält der Kunde ein einfaches, nicht übertragbares Recht, die Dateien **für private, nicht-kommerzielle Zwecke** zu nutzen, insbesondere die Teile für sich selbst auszudrucken.
2. Ist beim Produkt eine andere Lizenz angegeben (z.B. Creative Commons, MIT, GPL), gilt diese Lizenz vorrangig.
3. Sofern die Lizenz nichts anderes erlaubt, ist es nicht gestattet, die Dateien weiterzugeben, zu veröffentlichen, zu verkaufen oder gedruckte Teile daraus gewerblich zu verkaufen.
4. Für Software gelten zusätzlich etwaige der Software beiliegende Lizenzbedingungen.
5. Das Urheberrecht an den Konstruktionen und der Software verbleibt bei [Name].

## 8. Eigenschaften von 3D-gedruckten Teilen

Gedruckte Teile werden schichtweise im FDM-Verfahren hergestellt. Sichtbare Schichtlinien, kleine Spuren von Stützstrukturen, geringe Maßtoleranzen (üblicherweise ± [0,3] mm) sowie leichte Farbabweichungen zwischen Bildschirm, Abbildung und Material sind verfahrensbedingt und stellen keinen Mangel dar. Gedruckte Teile sind – sofern nicht ausdrücklich angegeben – nicht für sicherheitsrelevante Anwendungen, den Lebensmittelkontakt oder hohe Temperaturen bestimmt.

## 9. Eigentumsvorbehalt

Gelieferte Waren bleiben bis zur vollständigen Bezahlung unser Eigentum.

## 10. Rücktrittsrecht (Widerruf)

Verbraucher haben ein gesetzliches Rücktrittsrecht. Die Einzelheiten und das Muster-Widerrufsformular stehen in der [Widerrufsbelehrung](/index.php?r=page/widerruf).

## 11. Gewährleistung

Es gilt die gesetzliche Gewährleistung nach dem Verbrauchergewährleistungsgesetz (VGG) bzw. dem ABGB. Die Gewährleistungsfrist beträgt zwei Jahre ab Übergabe der Ware bzw. Bereitstellung des digitalen Inhalts. Mängel bitte per E-Mail an [E-Mail-Adresse] melden, wenn möglich mit Foto.

## 12. Haftung

Wir haften für Vorsatz und grobe Fahrlässigkeit. Die Haftung für leichte Fahrlässigkeit ist ausgeschlossen; dies gilt nicht für Personenschäden. Für Schäden, die durch unsachgemäße Verwendung gedruckter Teile oder durch Ausdrucke des Kunden selbst (z.B. Druckeinstellungen, Material) entstehen, übernehmen wir keine Haftung. Zwingende gesetzliche Bestimmungen, insbesondere das Produkthaftungsgesetz, bleiben unberührt.

## 13. Datenschutz

Informationen zur Verarbeitung personenbezogener Daten stehen in der [Datenschutzerklärung](/index.php?r=page/datenschutz).

## 14. Streitbeilegung, Recht und Gerichtsstand

1. Bei Fragen oder Beschwerden erreichst du uns unter [E-Mail-Adresse]. Verbraucher können sich außerdem an die Internet Ombudsstelle (www.ombudsstelle.at) wenden. [Wir sind zur Teilnahme an einem Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle nicht verpflichtet und nicht bereit.]
2. Es gilt österreichisches Recht unter Ausschluss des UN-Kaufrechts. Bei Verbrauchern gilt diese Rechtswahl nur, soweit dadurch nicht zwingende Schutzbestimmungen des Staates entzogen werden, in dem der Verbraucher seinen gewöhnlichen Aufenthalt hat.
3. Für Verbraucher mit Wohnsitz in Österreich gilt der gesetzliche Gerichtsstand (§ 14 KSchG). Für Unternehmer ist das sachlich zuständige Gericht in [Ort] zuständig.
MD,

'widerruf' => <<<'MD'
# Widerrufsbelehrung

> **Vorlage** – bitte alle Angaben in [eckigen Klammern] ersetzen und diesen Hinweis anschließend löschen.

Verbraucher haben gemäß dem Fern- und Auswärtsgeschäfte-Gesetz (FAGG) das folgende Rücktrittsrecht.

## Widerrufsrecht

Du hast das Recht, binnen **vierzehn Tagen** ohne Angabe von Gründen diesen Vertrag zu widerrufen.

Die Widerrufsfrist beträgt vierzehn Tage

- **bei Waren (gedruckte Teile):** ab dem Tag, an dem du oder ein von dir benannter Dritter, der nicht der Beförderer ist, die Waren in Besitz genommen hast bzw. hat. Bei mehreren Waren einer Bestellung, die getrennt geliefert werden, ab Erhalt der letzten Ware;
- **bei digitalen Inhalten (Downloads):** ab dem Tag des Vertragsabschlusses.

Um dein Widerrufsrecht auszuüben, musst du uns

**[Vor- und Nachname bzw. Firmenname]**
[Straße Hausnummer], [PLZ Ort], Österreich
E-Mail: [E-Mail-Adresse]

mittels einer eindeutigen Erklärung (z.B. ein mit der Post versandter Brief oder eine E-Mail) über deinen Entschluss, diesen Vertrag zu widerrufen, informieren. Du kannst dafür das unten stehende Muster-Widerrufsformular verwenden, das jedoch nicht vorgeschrieben ist.

Zur Wahrung der Widerrufsfrist reicht es aus, dass du die Mitteilung über die Ausübung des Widerrufsrechts vor Ablauf der Widerrufsfrist absendest.

## Folgen des Widerrufs

Wenn du diesen Vertrag widerrufst, haben wir dir alle Zahlungen, die wir von dir erhalten haben, einschließlich der Lieferkosten (mit Ausnahme der zusätzlichen Kosten, die sich daraus ergeben, dass du eine andere Art der Lieferung als die von uns angebotene, günstigste Standardlieferung gewählt hast), unverzüglich und spätestens binnen vierzehn Tagen ab dem Tag zurückzuzahlen, an dem die Mitteilung über deinen Widerruf dieses Vertrags bei uns eingegangen ist. Für diese Rückzahlung verwenden wir dasselbe Zahlungsmittel, das du bei der ursprünglichen Transaktion eingesetzt hast, es sei denn, mit dir wurde ausdrücklich etwas anderes vereinbart; in keinem Fall werden dir wegen dieser Rückzahlung Entgelte berechnet.

**Bei Waren** können wir die Rückzahlung verweigern, bis wir die Waren wieder zurückerhalten haben oder bis du den Nachweis erbracht hast, dass du die Waren zurückgesandt hast, je nachdem, welches der frühere Zeitpunkt ist.

Du hast die Waren unverzüglich und in jedem Fall spätestens binnen vierzehn Tagen ab dem Tag, an dem du uns über den Widerruf dieses Vertrags unterrichtest, an

[Rücksendeadresse]

zurückzusenden oder zu übergeben. Die Frist ist gewahrt, wenn du die Waren vor Ablauf der Frist von vierzehn Tagen absendest.

**Du trägst die unmittelbaren Kosten der Rücksendung der Waren.**

Du musst für einen etwaigen Wertverlust der Waren nur aufkommen, wenn dieser Wertverlust auf einen zur Prüfung der Beschaffenheit, Eigenschaften und Funktionsweise der Waren nicht notwendigen Umgang mit ihnen zurückzuführen ist.

## Ausnahmen und vorzeitiges Erlöschen des Widerrufsrechts

- **Digitale Inhalte (Downloads):** Das Widerrufsrecht erlischt, wenn wir mit der Bereitstellung des Downloads begonnen haben, nachdem du an der Kasse ausdrücklich zugestimmt hast, dass wir vor Ablauf der Widerrufsfrist mit der Vertragserfüllung beginnen, und du deine Kenntnis davon bestätigt hast, dass du dadurch dein Widerrufsrecht verlierst (§ 18 Abs. 1 Z 11 FAGG). Die Bestätigung erhältst du mit der Bestellbestätigung per E-Mail.
- **Individuell angefertigte Waren:** Kein Widerrufsrecht besteht bei Waren, die nach deinen Spezifikationen angefertigt oder eindeutig auf deine persönlichen Bedürfnisse zugeschnitten sind (§ 18 Abs. 1 Z 3 FAGG) – etwa Sonderanfertigungen in einer von dir gewünschten individuellen Größe oder mit persönlicher Beschriftung. Für Standardvarianten aus dem Shop (z.B. angebotene Größen und Farben) gilt das Widerrufsrecht.

---

## Muster-Widerrufsformular

*(Wenn du den Vertrag widerrufen willst, fülle bitte dieses Formular aus und sende es zurück.)*

An:
[Vor- und Nachname bzw. Firmenname], [Straße Hausnummer], [PLZ Ort], Österreich, E-Mail: [E-Mail-Adresse]

- Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*) / die Bereitstellung der folgenden digitalen Inhalte (*):
- Bestellnummer (z.B. DB-…):
- Bestellt am (*) / erhalten am (*):
- Name des/der Verbraucher(s):
- Anschrift des/der Verbraucher(s):
- Unterschrift des/der Verbraucher(s) (nur bei Mitteilung auf Papier):
- Datum:

(*) Unzutreffendes streichen.
MD,

];
