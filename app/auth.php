<?php
declare(strict_types=1);

/**
 * Eigene Anmeldung: E-Mail + Passwort. Zugang nur per Einladung durch den Admin.
 * Einladungs- und Passwort-Links enthalten einen Zufallsschluessel, in der Datenbank liegt nur dessen Hash.
 */

const PW_MIN = 10;
const INVITE_DAYS = 7;
const RESET_HOURS = 2;

function pw_problem(string $pw, string $pw2): ?string {
    if (mb_strlen($pw) < PW_MIN) { return t('Das Passwort braucht mindestens %d Zeichen.', PW_MIN); }
    if ($pw !== $pw2) { return t('Die beiden Passwörter sind nicht gleich.'); }
    return null;
}

/** Erzeugt einen neuen Link-Schluessel fuer einen Benutzer und gibt den Link zurueck. */
function token_issue(int $userId, string $purpose): string {
    $tok = bin2hex(random_bytes(24));
    $exp = $purpose === 'invite' ? date('Y-m-d H:i:s', time() + INVITE_DAYS * 86400) : date('Y-m-d H:i:s', time() + RESET_HOURS * 3600);
    $row = ['token_hash' => hash('sha256', $tok), 'token_purpose' => $purpose, 'token_expires' => $exp];
    if ($purpose === 'invite') { $row['invited_at'] = now(); }
    db_update('users', $userId, $row);
    return abs_url('password', ['t' => $tok]);
}
/** Sucht den Benutzer zu einem Link-Schluessel (nur gueltige, nicht abgelaufene). */
function token_user(string $tok): ?array {
    if (!preg_match('/^[a-f0-9]{48}$/', $tok)) { return null; }
    $u = db_one('SELECT * FROM users WHERE token_hash = ? AND active = 1', [hash('sha256', $tok)]);
    if (!$u || !$u['token_expires'] || strtotime($u['token_expires']) < time()) { return null; }
    return $u;
}
function token_clear(int $userId): void { db_update('users', $userId, ['token_hash' => null, 'token_purpose' => null, 'token_expires' => null]); }

/* Bremse gegen Durchprobieren: max. 8 Fehlversuche pro IP und 5 pro E-Mail in 15 Minuten */
function login_blocked(string $email): bool {
    $since = time() - 900;
    db_exec('DELETE FROM login_attempts WHERE at < ?', [time() - 86400]);
    return (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ? AND email <> 'register'", [client_ip(), $since]) >= 8
        || (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND at > ?', [strtolower($email), $since]) >= 5;
}
function login_failed(string $email): void { db_insert('login_attempts', ['ip' => client_ip(), 'email' => strtolower(mb_substr($email, 0, 190)), 'at' => time()]); }
/* Selbst-Registrierung ueber Event-Link: max. 15 neue Konten pro IP in 15 Minuten (z. B. viele Leute im selben WLAN) */
function register_blocked(): bool { return (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email = 'register' AND at > ?", [client_ip(), time() - 900]) >= 15; }
function register_count(): void { db_insert('login_attempts', ['ip' => client_ip(), 'email' => 'register', 'at' => time()]); }
function login_ok(string $email): void { db_exec('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]); }

function login_as(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['pwv'] = substr((string) $u['password_hash'], -12);
    db_update('users', (int) $u['id'], ['last_login' => now()]);
}

/** Einladung per Mail senden (in der Sprache der Person). Gibt den Link zurueck (damit der Admin ihn notfalls selbst weitergeben kann). */
function send_invite(int $userId, string $byName): array {
    $u = db_one('SELECT * FROM users WHERE id = ?', [$userId]);
    $link = token_issue($userId, 'invite');
    $sent = with_lang(lang_of($u), function () use ($u, $byName, $link) {
        $first = e(explode(' ', (string) $u['name'])[0]);
        $html = mail_html(t('Willkommen in der Crew! 🐧'),
            '<p>' . t('Hallo %s,', $first) . '</p><p>' . t('%1$s hat dich ins <b>%2$s</b> eingeladen. Dort siehst du alle Events mit allen Infos und meldest dich für Schichten.', e($byName), e(cfg('app_name'))) . '</p>'
            . '<p>' . t('Klick auf den Knopf und leg dein Passwort fest. Der Link gilt %d Tage.', INVITE_DAYS) . '</p>',
            t('Passwort festlegen'), $link);
        return send_mail([$u['email']], t('Einladung: %s', cfg('app_name')), $html);
    });
    return ['sent' => $sent, 'link' => $link];
}

function send_reset(array $u): bool {
    $link = token_issue((int) $u['id'], 'reset');
    return with_lang(lang_of($u), function () use ($u, $link) {
        $html = mail_html(t('Neues Passwort'),
            '<p>' . t('Hallo %s,', e(explode(' ', (string) $u['name'])[0])) . '</p><p>' . t('für dein Konto wurde ein neues Passwort angefordert. Der Link gilt %d Stunden.', RESET_HOURS) . '</p>'
            . '<p>' . t('Warst du das nicht? Dann ignoriere diese Mail einfach, dein Passwort bleibt gleich.') . '</p>',
            t('Neues Passwort festlegen'), $link);
        return send_mail([$u['email']], t('Passwort zurücksetzen – %s', cfg('app_name')), $html);
    });
}
