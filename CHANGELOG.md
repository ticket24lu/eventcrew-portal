# Änderungen

## 1.3.3
- Löschen einer Person nur noch mit eigener roter Bestätigung auf der Seite („Jo, definitiv läschen“) – nicht mehr nur über die Browser-Nachfrage, die manche installierten Apps überspringen
- Team-Seite auf dem Handy: Liste als Karten, nichts mehr breiter als der Bildschirm, Knöpfe überlappen nicht mehr
- Lange Auswahltexte (Rolle, Sprache) passen sich auf schmalen Bildschirmen an

## 1.3.2
- „Powered by Ticket24.lu“ mit kleinem Logo unten auf jeder Seite, auf den Anmeldeseiten und in den E-Mails (Link zu ticket24.lu)

## 1.3.1
- Flyer direkt auf den Event-Seiten: auf der Seite „Maach mat“ (QR-Code/Link) groß links neben dem Formular, auf dem Handy unter „Flyer kucken“
- Event-Seite fürs Team zeigt den Flyer mit QR-Code statt nur des Bildes; Event-Manager sehen ihn auch in der Planung
- Flyer-PDF in LB, DE oder FR für alle aus dem Team und für Gäste mit gültigem Event-Link herunterladbar (Team-Plan bleibt nur für Event-Manager)
- Event-Bild auch für Gäste mit gültigem Event-Link sichtbar

## 1.3.0
- Einfache Anmeldung über QR-Code und Event-Link: Wer noch kein Konto hat, erstellt es direkt dort (Name, E-Mail, Handy, Passwort) und landet gleich bei den Schichten des Events
- Wer schon ein Konto hat, meldet sich auf derselben Seite an
- QR-Code auf dem Flyer, Link und Text zum Teilen enthalten einen geheimen Schlüssel pro Event; „Neuer Link“ macht alte Links und Flyer ungültig
- Event-Manager bekommen eine Mail, wenn sich jemand neu registriert; im Team sind diese Konten mit „QR“ markiert
- Ein- und ausschaltbar unter Einstellungen > Allgemein (Standard: an). Ohne Event-Link bleibt der Zugang nur per Einladung
- Schutz gegen Missbrauch: Zustimmung zur Datennutzung, Begrenzung pro Internetanschluss (auch bei vielen Leuten im selben WLAN)
- Anmeldeseiten auf dem Handy kompakter, Formular steht oben

## 1.2.1
- Sprachauswahl als Dropdown mit Flaggen (Lëtzebuergesch, Deutsch, Français) – oben, auf der Anmeldeseite und unten auf jeder Seite
- Menüleiste aufgeräumt: kein Überlappen mehr; bei mittlerer Bildschirmbreite nur Symbole, der aktive Bereich behält seinen Namen
- Behoben: nach einem Update konnte die App noch das alte Design aus dem Speicher zeigen

## 1.2.0
- Drei Sprachen: Lëtzebuergesch (Standard), Deutsch und Français – Umschalter LB · DE · FR oben und auf der Anmeldeseite
- Jede Person hat ihre eigene Sprache (Mein Konto); Einladungen, Info-Mails, Neuigkeiten kommen in dieser Sprache
- Flyer und Team-Plan als PDF wahlweise auf LB, DE oder FR
- Standard-Sprache des Portals unter Einstellungen > Allgemein
- Neue Rolle Administrator: voller Zugang, für Event-Manager und Crew unsichtbar (Team-Liste, Einteilung, Rundmails). Der Admin aus der Ersteinrichtung wird automatisch Administrator
- Event-Manager: alles außer Updates, E-Mail-Einstellungen (Microsoft 365) und Cronjob
- Neu: Neuigkeiten – der Event-Manager schreibt Infos fürs Team, optional angeheftet und mit Event verknüpft, und schickt sie per Mail (BCC) an alle
- Neuigkeiten erscheinen auf der Startseite und haben eine eigene Seite mit Zähler für Neues

## 1.1.0
- Events über mehrere Tage: ersten und letzten Tag eintragen, Anzeige z. B. „Freitag, 11.06. – Sonntag, 13.06.2027 · 3 Tage“
- Schichten pro Tag: Tag aus einer Liste wählen, Schichten nach Tagen gruppiert, „+ Schicht an diesem Tag“
- Neu: „Gleiche Schicht an allen Tagen anlegen“ mit einem Klick
- Flyer, Team-Plan und Text zum Teilen zeigen bei mehrtägigen Events den Tag zu jeder Schicht
- Orte: Patinoire Kockelscheuer (42, rue de Bettembourg, L-1899 Luxembourg) ist als Standard vorausgewählt
- Anderen Ort direkt beim Event eingeben und für später speichern; Verwaltung unter Einstellungen > Orte (bearbeiten, löschen, Standard wählen)
- Webseite des Orts wird auf der Event-Seite fürs Team verlinkt

## 1.0.0
- Erste Version des EventCrew-Family Team-Portals (abgeleitet vom Ticket24 Team-Portal)
- Eigener Login mit E-Mail und Passwort, Zugang nur per Einladung durch den Event-Manager
- Einladung und „Passwort vergessen“ per Mail über Microsoft 365 (Graph, Shared Mailbox); geht keine Mail raus, zeigt das Portal den Link zum Weitergeben
- Events mit allen Infos: Ort, Adresse, Treffpunkt, Dresscode, Kontakt, Infotext, eigenes Bild
- Schichten anlegen, freigeben, Anmeldungen bestätigen oder ablehnen, Leute direkt einteilen
- Event-Seite fürs Team mit allen Infos, Karte, Schichten und „Ich bin dabei“
- Flyer als PDF (A4, mit QR-Code zur Anmeldung) und Team-Plan als PDF pro Event
- Text zum Teilen (WhatsApp) und QR-Code als Bild
- Updates direkt aus GitHub über Einstellungen > Updates, mit Sicherung und Wiederherstellen
- App zum Installieren aufs Handy (PWA)
