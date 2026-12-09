# EventCrew-Family Team-Portal

Webportal für die EventCrew-Family: Der Event-Manager legt Events mit allen Infos an, plant Schichten und erstellt Flyer und Team-Plan als PDF. Das Team meldet sich an und trägt sich für Schichten ein.

Abgeleitet vom Ticket24 Team-Portal, aber **ohne** WordPress-Anbindung, ohne Abrechnung und ohne Check-in-App.

## Was drin ist

**Sprachen:** Lëtzebuergesch (Standard), Deutsch, Français. Jede Person wählt ihre Sprache; Mails, Flyer und Team-Plan gibt es in allen drei Sprachen.

**Rollen:**
- **Administrator** – alles, inkl. Updates, E-Mail (Microsoft 365) und Cronjob. Für alle anderen unsichtbar. Der Admin aus der Ersteinrichtung ist Administrator.
- **Event-Manager** – Events, Schichten, Team, Neuigkeiten, Orte, Flyer. Kein Zugriff auf Updates, E-Mail-Einstellungen und Cronjob.
- **Crew** – sieht Events und Neuigkeiten, meldet sich für Schichten.

| Bereich | Event-Manager | Crew |
|---|---|---|
| **Login** | E-Mail + Passwort | E-Mail + Passwort. Zugang per Einladung – oder selbst registrieren über QR-Code/Link eines Events |
| **Team** | Leute per E-Mail einladen, Einladung erneut senden, Passwort-Link senden, Rolle, sperren, löschen | Eigene Daten und Passwort unter „Mein Konto“ |
| **Events** | Anlegen für einen oder mehrere Tage, Ort aus gespeicherter Liste (Standard: Patinoire Kockelscheuer) oder neu, Treffpunkt, Dresscode, Kontakt, Infotext, Bild; verstecken; löschen | Event-Seite mit allen Infos, Karte und Schichten |
| **Schichten** | Pro Tag (oder an allen Tagen auf einmal): Bereich, Von–Bis, Anzahl Personen, Hinweis; freigeben oder als Entwurf halten; Leute direkt einteilen | „Ich bin dabei“ mit Nachricht; abmelden (bestätigte Einsätze bis 48 Std. vorher) |
| **Freigabe** | Anmeldungen bestätigen oder ablehnen (Übersicht + Event-Seite), Warnung bei Überbesetzung | Status „Angefragt / Bestätigt / Abgelehnt“ |
| **Neuigkeiten** | Infos fürs Team schreiben, anheften, mit Event verknüpfen und per Mail an alle senden | Neuigkeiten auf der Startseite und eigener Seite |
| **Material** | Flyer (PDF, A4, mit QR-Code), Team-Plan (PDF), Text zum Teilen für WhatsApp, QR-Code als Bild, ganzes Team per Mail informieren | – |

## Installation

Voraussetzung: Webspace mit PHP 8.1 oder neuer (mit `pdo_sqlite` oder MySQL, `curl`, `gd`, `sodium`, `zip`). Ideal ist eine Subdomain, z. B. `team.eventcrew-family.lu`.

1. Das Release-Paket `eventcrew-portal.zip` (GitHub → Releases) entpacken und den Ordner `eventcrew` auf den Server laden.
2. Die Subdomain auf **`eventcrew/public`** zeigen lassen. Geht das nicht, auf `eventcrew` zeigen lassen: Die mitgelieferte `.htaccess` leitet dann um und sperrt die anderen Ordner.
3. Der Ordner `data/` muss für PHP beschreibbar sein. Für Updates auch `app/`, `public/` und `cron/`.
4. Die Adresse im Browser öffnen. Die **Ersteinrichtung** startet: Portal-Name, dein Name, E-Mail und Passwort. Direkt nach dem Hochladen machen – die Seite ist nur erreichbar, bis die Einrichtung fertig ist.
5. Danach unter **Einstellungen**: E-Mail einrichten (siehe unten), Flyer-Texte, Update-Quelle.
6. **Team → Person einladen**. Die Person bekommt eine Mail, legt ihr Passwort fest und ist drin.

Eine `config.php` ist nicht nötig. Nur wer MySQL statt SQLite will, kopiert `app/config.sample.php` nach `app/config.php`. Microsoft-Geheimnis und GitHub-Token werden verschlüsselt gespeichert, der Schlüssel dafür liegt in `data/secret.key`. Diese Datei beim Umzug mitnehmen.

## E-Mail über Microsoft 365 (Graph + Shared Mailbox)

Das Portal sendet aus einer Shared Mailbox (z. B. `team@eventcrew-family.lu`). Eine Shared Mailbox braucht keine Lizenz.

1. **Shared Mailbox** im Exchange Admin Center anlegen, falls noch nicht vorhanden.
2. **App registrieren:** Entra Admin Center → App-Registrierungen → Neue Registrierung, Name z. B. „EventCrew Team-Portal“, nur eigene Organisation.
3. **Berechtigung:** API-Berechtigungen → Microsoft Graph → **Anwendungsberechtigungen** → `Mail.Send` → **„Administratorzustimmung erteilen“**.
4. **Geheimnis:** Zertifikate & Geheimnisse → Neuer geheimer Clientschlüssel. Den **Wert** sofort kopieren. Ablaufdatum notieren und rechtzeitig erneuern.
5. **Empfohlen:** Die App in Exchange Online auf die Shared Mailbox beschränken („RBAC for Applications“), sonst darf sie aus jedem Postfach senden.
6. Im Portal unter **Einstellungen → E-Mail** eintragen: Shared Mailbox, Verzeichnis-ID, Anwendungs-ID, Geheimnis-Wert. „E-Mail-Versand aktiv“ anhaken, speichern, **Testmail** senden.

Die bestehende App-Registrierung vom Ticket24-Portal kann mitbenutzt werden, wenn sie aus derselben Organisation sendet – dann nur eine andere Shared Mailbox eintragen.

| Wann | An wen |
|---|---|
| Einladung / Passwort vergessen | die Person |
| Schichten neu (Haken „Team per Mail informieren“ oder Knopf auf der Event-Seite) | alle aktiven Crew-Mitglieder in BCC, max. 1 Mail pro Event alle 15 Min. |
| Jemand meldet sich | Event-Manager (oder die Adressen unter „Neue Meldungen melden an“) |
| Bestätigt / abgelehnt / eingeteilt / aus Schicht genommen | die Person |

Geht eine Mail nicht raus, läuft das Portal normal weiter. Bei Einladungen zeigt es dann den Link an, den du selbst weitergibst. Fehler stehen in `data/mail.log` und unter Einstellungen.

## Updates über GitHub

1. Unter **Einstellungen → Updates** das Repository eintragen (Standard: `ticket24lu/eventcrew-portal`).
2. Bei privatem Repository einen **Fine-grained Token** anlegen: nur dieses Repository, Berechtigung „Contents: Read-only“. Ins Feld „GitHub-Token“ eintragen.
3. „Nach Updates suchen“ → „Jetzt installieren“. Vorher wird automatisch eine Sicherung angelegt, die du dort auch wiederherstellen kannst.
4. Automatisch: Cronjob stündlich auf den Link unter **Einstellungen → Allgemein** (oder `php …/cron/cron.php`) und den Haken „Updates automatisch installieren“ setzen.

`data/` (Datenbank, Bilder, Schlüssel) und `app/config.php` werden bei Updates nie verändert.

## Entwicklung

Neue Version: `app/version.php` hochzählen, `CHANGELOG.md` ergänzen, auf `main` pushen. Der Workflow `.github/workflows/release.yml` baut `eventcrew-portal.zip` und legt das Release an.
