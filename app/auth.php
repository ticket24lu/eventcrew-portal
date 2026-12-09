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
    if (mb_strlen($pw) < PW_MIN) { return 'Das Passwort braucht mindestens ' . PW_MIN . ' Zeichen.'; }
    if ($pw !== $pw2) { return 'Die beiden Passwörter sind nicht gleich.'; }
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
    return (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ?', [client_ip(), $since]) >= 8
        || (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND at > ?', [strtolower($email), $since]) >= 5;
}
function login_failed(string $email): void { db_insert('login_attempts', ['ip' => client_ip(), 'email' => strtolower(mb_substr($email, 0, 190)), 'at' => time()]); }
function login_ok(string $email): void { db_exec('DELETE FROM login_attempts WHERE email = ?', [strtolower($email)]); }

function login_as(array $u): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['pwv'] = substr((string) $u['password_hash'], -12);
    db_update('users', (int) $u['id'], ['last_login' => now()]);
}

/** Einladung per Mail senden. Gibt den Link zurueck (damit der Admin ihn notfalls selbst weitergeben kann). */
function send_invite(int $userId, string $byName): array {
    $u = db_one('SELECT * FROM users WHERE id = ?', [$userId]);
    $link = token_issue($userId, 'invite');
    $first = e(explode(' ', (string) $u['name'])[0]);
    $html = mail_html('Willkommen in der Crew! 🐧',
        "<p>Hallo $first,</p><p>" . e($byName) . ' hat dich ins <b>' . e(cfg('app_name')) . '</b> eingeladen. Dort siehst du alle Events mit allen Infos und meldest dich für Schichten.</p>'
        . '<p>Klick auf den Knopf und leg dein Passwort fest. Der Link gilt ' . INVITE_DAYS . ' Tage.</p>',
        'Passwort festlegen', $link);
    $sent = send_mail([$u['email']], 'Einladung: ' . cfg('app_name'), $html);
    return ['sent' => $sent, 'link' => $link];
}

function send_reset(array $u): bool {
    $link = token_issue((int) $u['id'], 'reset');
    $html = mail_html('Neues Passwort',
        '<p>Hallo ' . e(explode(' ', (string) $u['name'])[0]) . ',</p><p>für dein Konto wurde ein neues Passwort angefordert. Der Link gilt ' . RESET_HOURS . ' Stunden.</p>'
        . '<p>Warst du das nicht? Dann ignoriere diese Mail einfach, dein Passwort bleibt gleich.</p>',
        'Neues Passwort festlegen', $link);
    return send_mail([$u['email']], 'Passwort zurücksetzen – ' . cfg('app_name'), $html);
}
