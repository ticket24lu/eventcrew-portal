# EventCrew-Family Team-Portal

PHP 8.1+ ohne Framework/Composer. Webroot = `public/`. Daten in `data/` (nie committen, nie per Update anfassen).
Abgeleitet vom Ticket24 Team-Portal, aber eigenständig: kein WordPress, keine Abrechnung, keine Check-in-App.

## Neue Version veroeffentlichen
1. `app/version.php` hochzaehlen (SemVer).
2. Alle PHP-Dateien linten: `for f in $(find . -name '*.php' -not -path './.git/*'); do php -l $f; done`
3. In `CHANGELOG.md` einen Abschnitt `## X.Y.Z` mit kurzen Notizen auf Deutsch ergaenzen.
4. Commit und Push auf `main` (keine Tags pushen – das macht der Workflow).
5. `.github/workflows/release.yml` erstellt Tag + Release mit `eventcrew-portal.zip`, sobald die Version neu ist. Das Portal installiert es selbst (Einstellungen > Updates).

## Regeln
- Datenbank-Aenderungen nur ueber neue Schritte in `db_migrate()` (`app/db.php`) – neuen Schluessel im Array `$steps` anhaengen, alte nie aendern.
- Nie `app/config.php` oder `data/` ins Paket.
- Mehrsprachig (`app/i18n.php`): Texte im Code auf Deutsch in `t('…')`, Übersetzungen in `app/lang/lb.php` und `app/lang/fr.php` (Schlüssel = deutscher Text). Neue Texte immer in beiden Dateien ergänzen. Mails/PDFs mit `with_lang()` in der Sprache der Empfänger.
- Rollen: `superadmin` (Administrator, unsichtbar, alles), `admin` (Event-Manager, ohne Updates/E-Mail/Cron), `staff` (Crew). `require_super()` für Updates, E-Mail, Cron.
- Datum TT.MM.JJJJ, 24 Std.
- Login nur per Einladung (`app/auth.php`): Links enthalten Zufallsschluessel, in der DB liegt nur der SHA-256-Hash.
- Mails nur ueber `send_mail()` (Microsoft Graph, Shared Mailbox). Fehler duerfen das Portal nie blockieren.
- Lokal testen: `app/config.php` mit `['graph' => ['enabled' => true, 'mock' => true, 'sender' => 'team@test.lu']]`, dann `php -S 127.0.0.1:8099 -t public`. Mails landen in `data/mail-outbox/`.
