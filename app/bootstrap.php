<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('DATA_DIR', dirname(__DIR__) . '/data');

// config.php ist optional (nur fuer Datenbank/Spezialfaelle). Alles andere wird im Admin-Portal eingestellt.
$cfgFile = APP_DIR . '/config.php';
$GLOBALS['CFG'] = array_replace([
    'app_name' => 'EventCrew-Family Team', 'timezone' => 'Europe/Luxembourg',
    'db' => ['driver' => 'sqlite', 'sqlite' => DATA_DIR . '/portal.sqlite'],
    'graph' => [], 'update_repo' => 'ticket24lu/eventcrew-portal',
], is_file($cfgFile) ? (array) require $cfgFile : []);

/** Im Portal einstellbare Werte (Tabelle settings, Schluessel "cfg.*") haben Vorrang vor config.php. */
const CFG_EDITABLE = ['app_name', 'base_url', 'cron_key', 'graph', 'update_repo', 'update_token', 'update_auto', 'flyer', 'default_lang', 'self_register'];
function cfg(string $k, $default = null) {
    static $ov = null;
    if (in_array($k, CFG_EDITABLE, true)) {
        if ($ov === null || !empty($GLOBALS['CFG_RELOAD'])) {
            $ov = []; $GLOBALS['CFG_RELOAD'] = false;
            try { foreach (db_all("SELECT k, v FROM settings WHERE k LIKE 'cfg.%'") as $r) { $ov[substr($r['k'], 4)] = json_decode((string) $r['v'], true); } } catch (Throwable $e) {}
        }
        if (array_key_exists($k, $ov) && $ov[$k] !== null && $ov[$k] !== '') { return secret_open_deep($ov[$k]); }
    }
    return $GLOBALS['CFG'][$k] ?? $default;
}
function cfg_set(string $k, $v): void { setting_set('cfg.' . $k, json_encode($v, JSON_UNESCAPED_UNICODE)); $GLOBALS['CFG_RELOAD'] = true; }
function cfg_raw(string $k) { $r = db_one('SELECT v FROM settings WHERE k = ?', ['cfg.' . $k]); return $r ? json_decode((string) $r['v'], true) : null; }

/* Geheimnisse (Microsoft-Secret, GitHub-Token) verschluesselt in der Datenbank ablegen */
function secret_key(): string {
    $f = DATA_DIR . '/secret.key';
    if (!is_file($f)) { file_put_contents($f, random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)); @chmod($f, 0600); }
    return (string) file_get_contents($f);
}
function secret_seal(string $plain): string {
    if ($plain === '') { return ''; }
    $n = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'enc:' . base64_encode($n . sodium_crypto_secretbox($plain, $n, secret_key()));
}
function secret_open_deep($v) {
    if (is_array($v)) { return array_map('secret_open_deep', $v); }
    if (is_string($v) && str_starts_with($v, 'enc:')) {
        $raw = base64_decode(substr($v, 4));
        $p = @sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), secret_key());
        return $p === false ? '' : $p;
    }
    return $v;
}
function base_url(): string {
    $b = (string) cfg('base_url', '');
    if ($b !== '') { return rtrim($b, '/'); }
    if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])) { return ''; }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}

date_default_timezone_set(cfg('timezone', 'Europe/Luxembourg'));
foreach (['', '/uploads', '/sessions'] as $d) {
    if (!is_dir(DATA_DIR . $d)) { @mkdir(DATA_DIR . $d, 0770, true); }
}

require APP_DIR . '/i18n.php';
require APP_DIR . '/db.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/qr.php';
require APP_DIR . '/pdf.php';
require APP_DIR . '/mail.php';
require APP_DIR . '/update.php';

/* ---------- Session ---------- */
if (PHP_SAPI !== 'cli') {
    // Angemeldet bleiben (30 Tage) – wichtig fuer die App auf dem Handy (PWA)
    $life = 30 * 86400;
    session_save_path(DATA_DIR . '/sessions');
    ini_set('session.gc_maxlifetime', (string) $life);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_name('eventcrew');
    $cookie = ['lifetime' => $life, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')];
    session_set_cookie_params($cookie);
    session_start();
    if (!empty($_SESSION['uid'])) {   // Ablauf bei jeder Nutzung verlaengern
        setcookie(session_name(), session_id(), ['expires' => time() + $life] + array_diff_key($cookie, ['lifetime' => 1]));
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

/* ---------- Helfer ---------- */
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function url(string $p = 'dashboard', array $q = []): string {
    return 'index.php?' . http_build_query(['p' => $p] + $q);
}
function redirect(string $p, array $q = []): never { header('Location: ' . url($p, $q)); exit; }

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(419); exit(t('Sitzung abgelaufen. Bitte Seite neu laden.'));
    }
}


/* Luxemburger Format: TT.MM.JJJJ und 24h (HH:MM). Nimmt auch JJJJ-MM-TT an. */
function parse_date_lu(string $s): ?string {
    $s = trim($s);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $s, $m)) { [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]]; }
    elseif (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{2}|\d{4})$/', $s, $m)) { [$d, $mo, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]]; if ($y < 100) { $y += 2000; } }
    else { return null; }
    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}
function parse_time_lu(string $s): ?string {
    $s = trim(str_ireplace(['uhr', 'h'], ['', ':'], trim($s)), " :");
    if (preg_match('/^(\d{1,2})(?::|\.)?(\d{2})?:?$/', $s, $m) && (int) $m[1] < 24 && (int) ($m[2] ?? 0) < 60) { return sprintf('%02d:%02d', (int) $m[1], (int) ($m[2] ?? 0)); }
    return null;
}
function lu_date(?string $dt): string { return $dt ? date('d.m.Y', strtotime($dt)) : ''; }

function fdate(?string $dt, bool $withTime = true): string {
    if (!$dt) { return '–'; }
    $t = strtotime($dt);
    return wd_name((int) date('w', $t), false) . ' ' . date('d.m.Y', $t) . ($withTime ? ' · ' . date('H:i', $t) : '');
}
function ftime(?string $dt): string { return $dt ? date('H:i', strtotime($dt)) : '–'; }
function now(): string { return date('Y-m-d H:i:s'); }

function setting(string $k, $default = '') {
    $r = db_one('SELECT v FROM settings WHERE k = ?', [$k]);
    return $r ? $r['v'] : $default;
}
function setting_set(string $k, $v): void {
    db_exec('DELETE FROM settings WHERE k = ?', [$k]);
    db_exec('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, (string) $v]);
}

/* ---------- Login ---------- */
function me(): ?array {
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['uid']) ? db_one('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]) : null;
        // Passwort geaendert -> andere Sitzungen sind abgemeldet
        if ($u && (!$u['password_hash'] || !hash_equals(substr((string) $u['password_hash'], -12), (string) ($_SESSION['pwv'] ?? '')))) { $u = null; unset($_SESSION['uid']); }
    }
    return $u ?: null;
}
/* Rollen: superadmin = Administrator (alles, fuer andere unsichtbar), admin = Event-Manager (alles ausser Updates, E-Mail/Microsoft, Cronjob), staff = Crew */
const ROLES = ['staff', 'admin', 'superadmin'];
function role_is_manager(?string $r): bool { return $r === 'admin' || $r === 'superadmin'; }
function is_admin(): bool { return role_is_manager(me()['role'] ?? null); }
function is_super(): bool { return (me()['role'] ?? '') === 'superadmin'; }
function role_label(string $r): string { return ['superadmin' => t('Administrator'), 'admin' => t('Event-Manager'), 'staff' => t('Crew')][$r] ?? $r; }
/** SQL-Bedingung: Administratoren vor Nicht-Administratoren verstecken */
function hide_super_sql(string $alias = ''): string { return is_super() ? '1=1' : ($alias !== '' ? $alias . '.' : '') . "role <> 'superadmin'"; }
function require_login(): array {
    $u = me();
    if (!$u) { redirect('login'); }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if (!role_is_manager($u['role'])) { http_response_code(403); flash(t('Nur für Event-Manager.'), 'err'); redirect('dashboard'); }
    return $u;
}
function require_super(): array {
    $u = require_login();
    if ($u['role'] !== 'superadmin') { http_response_code(403); flash(t('Nur für den Administrator.'), 'err'); redirect('dashboard'); }
    return $u;
}

function status_badge(string $s): string {
    $m = ['pending' => ['or', t('Angefragt')], 'approved' => ['ok', t('Bestätigt')], 'rejected' => ['err', t('Abgelehnt')], 'withdrawn' => ['', t('Abgemeldet')]];
    [$c, $t] = $m[$s] ?? ['', $s];
    return '<span class="b ' . $c . '">' . e($t) . '</span>';
}
function initials(string $n): string {
    $p = preg_split('/\s+/', trim($n)); $i = mb_substr($p[0] ?? '?', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : '');
    return e(mb_strtoupper($i));
}
function date_chip(?string $dt): string {
    if (!$dt) { return ''; }
    $t = strtotime($dt);
    return '<span class="date"><b>' . date('d', $t) . '</b>' . e(mon_short((int) date('n', $t))) . '</span>';
}

function client_ip(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }
function client_ua(): string { return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250); }
