<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

function view(string $name, array $vars = [], ?string $title = null, ?string $sub = null, string $heroActions = ''): never {
    extract($vars);
    ob_start();
    require APP_DIR . '/views/' . $name . '.php';
    $content = ob_get_clean();
    require APP_DIR . '/views/layout.php';
    exit;
}
function bare(string $name, array $vars = []): never { extract($vars); require APP_DIR . '/views/' . $name . '.php'; exit; }

/** Schichten inkl. Zaehler */
function shifts_with_counts(string $where, array $params): array {
    return db_all("SELECT s.*, e.title AS event_title, e.location, e.image, e.id AS event_id,
            (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'approved') AS approved,
            (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'pending') AS pending
        FROM shifts s JOIN events e ON e.id = s.event_id WHERE $where ORDER BY s.start_at, s.position", $params);
}

/** Event-Felder aus dem Formular lesen */
function event_form(array $old = []): array {
    $str = fn($k) => trim((string) ($_POST[$k] ?? ''));
    $sd = parse_date_lu($str('start_date')); $st = parse_time_lu($str('start_time')) ?: '00:00';
    $ed = parse_date_lu($str('end_date')) ?: $sd; $et = parse_time_lu($str('end_time'));
    if ($ed < (string) $sd) { $ed = $sd; }
    $end = null;
    if ($sd && $et) {
        $end = "$ed $et";
        // ueber Mitternacht: letzter Abend endet erst am Folgetag (z. B. letzter Tag Sonntag, Ende 02:00 = Montag 02:00)
        if (strtotime($end) <= strtotime("$sd $st") || ($ed !== $sd && $et <= '06:00')) { $end = date('Y-m-d H:i', strtotime($end . ' +1 day')); }
    } elseif ($sd && $ed !== $sd) {
        $end = "$ed 23:59";   // mehrtaegig ohne Endzeit
    }
    // Ort: gespeicherter Ort oder neuer Ort (optional fuer spaeter speichern)
    $loc = ['location' => $str('location'), 'address' => $str('address'), 'location_url' => $str('location_url')];
    if ($loc['location_url'] !== '' && !preg_match('#^https?://#i', $loc['location_url'])) { $loc['location_url'] = 'https://' . $loc['location_url']; }
    $lid = (string) ($_POST['location_id'] ?? 'new');
    if (ctype_digit($lid) && ($l = db_one('SELECT * FROM locations WHERE id = ?', [(int) $lid]))) {
        $loc = ['location' => $l['name'], 'address' => $l['address'], 'location_url' => $l['url']];
    } elseif ($lid === 'new' && !empty($_POST['save_location']) && $loc['location'] !== '') {
        if (!db_one('SELECT id FROM locations WHERE LOWER(name) = ?', [mb_strtolower($loc['location'])])) {
            db_insert('locations', ['name' => $loc['location'], 'address' => $loc['address'], 'url' => $loc['location_url'], 'is_default' => 0, 'created_at' => now()]);
            flash(t('Neuer Ort „%s“ gespeichert – er steht ab jetzt in der Auswahl.', $loc['location']));
        }
    }
    return [
        'title' => $str('title') ?: ($old['title'] ?? ''), 'start_at' => $sd ? "$sd $st" : ($old['start_at'] ?? null), 'end_at' => $end,
        'location' => $loc['location'], 'address' => $loc['address'], 'location_url' => $loc['location_url'], 'meet_point' => $str('meet_point'), 'dresscode' => $str('dresscode'),
        'contact_name' => $str('contact_name'), 'contact_phone' => $str('contact_phone'), 'info' => $str('info'), 'notes' => $str('notes'),
    ];
}

/** Hochgeladenes Bild als JPEG (max. 1600 px) in data/uploads speichern */
function save_upload_image(string $field, string $prefix): ?string {
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) { return null; }
    if ($_FILES[$field]['size'] > 15_000_000) { flash(t('Bild ist zu groß (max. 15 MB).'), 'err'); return null; }
    $img = @imagecreatefromstring((string) file_get_contents($_FILES[$field]['tmp_name']));
    if (!$img) { flash(t('Bild konnte nicht gelesen werden (JPG, PNG oder WebP).'), 'err'); return null; }
    $w = imagesx($img); $h = imagesy($img); $s = min(1, 1600 / max($w, $h));
    $nw = (int) round($w * $s); $nh = (int) round($h * $s);
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 0, 0, 0));
    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $name = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.jpg';
    imagejpeg($dst, DATA_DIR . '/uploads/' . $name, 86);
    return $name;
}

/** Fertiger Text zum Teilen (WhatsApp, Facebook …) */
function invite_text(array $ev, array $shifts): string {
    $l = ['🐧 ' . t('%s sucht Verstärkung!', cfg('app_name')), '', '*' . $ev['title'] . '*', '📅 ' . ev_when($ev)];
    if ($ev['location']) { $l[] = '📍 ' . $ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''); }
    if (!empty($ev['location_url'])) { $l[] = '🔗 ' . $ev['location_url']; }
    if ($ev['meet_point']) { $l[] = t('Treffpunkt') . ': ' . $ev['meet_point']; }
    if ($ev['dresscode']) { $l[] = t('Dresscode / Mitbringen') . ': ' . $ev['dresscode']; }
    if (trim((string) $ev['info']) !== '') { $l[] = ''; $l[] = trim((string) $ev['info']); }
    $open = array_filter($shifts, fn($s) => $s['released']);
    if ($open) {
        $l[] = ''; $l[] = t('Schichten') . ':';
        $multi = is_multiday($ev);
        foreach ($open as $s) { $free = max(0, $s['needed'] - $s['approved']); $l[] = '• ' . ($multi ? day_label(substr($s['start_at'], 0, 10), false) . ' ' : '') . $s['position'] . ' ' . ftime($s['start_at']) . '–' . with_oclock(ftime($s['end_at'])) . ': ' . ($free ? t('noch %d frei', $free) : t('voll')); }
    }
    $l[] = ''; $l[] = t('Jetzt melden') . ': ' . event_link((int) $ev['id']);
    if ($ev['contact_name'] || $ev['contact_phone']) { $l[] = t('Fragen?') . ' ' . trim($ev['contact_name'] . ' ' . $ev['contact_phone']); }
    return implode("\n", $l);
}

/** Welche Rolle darf der aktuelle Benutzer vergeben? Administrator nur durch den Administrator. */
function allowed_role(string $r): string {
    if ($r === 'superadmin' && is_super()) { return 'superadmin'; }
    return $r === 'admin' ? 'admin' : 'staff';
}

function pdf_send(string $bin, string $name, bool $download): never {
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"');
    header('Cache-Control: private, no-store');
    echo $bin; exit;
}
function file_slug(string $s): string { return trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT', $s)), '-') ?: 'Event'; }

$p = preg_replace('/[^a-z_]/', '', (string) ($_GET['p'] ?? 'dashboard'));

/* ---------- App (PWA): Manifest und Service Worker ---------- */
if ($p === 'manifest') {
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo json_encode([
        'name' => cfg('app_name', 'EventCrew-Family Team'), 'short_name' => 'EventCrew', 'id' => './?app=eventcrew',
        'description' => t('Events, Infos und Schichten für die EventCrew-Family'),
        'start_url' => 'index.php?p=dashboard&source=pwa', 'scope' => './', 'display' => 'standalone',
        'background_color' => '#0B0B0D', 'theme_color' => '#0B0B0D', 'lang' => lang(),
        'icons' => [
            ['src' => 'assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => 'assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => 'assets/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => t('Offene Schichten'), 'url' => 'index.php?p=shifts', 'icons' => [['src' => 'assets/icons/icon-192.png', 'sizes' => '192x192']]],
            ['name' => t('Meine Einsätze'), 'url' => 'index.php?p=mine', 'icons' => [['src' => 'assets/icons/icon-192.png', 'sizes' => '192x192']]],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
if ($p === 'sw') {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-cache');
    header('Service-Worker-Allowed: ./');
    echo str_replace('__VERSION__', app_version(), (string) file_get_contents(__DIR__ . '/assets/sw.js'));
    exit;
}
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) { csrf_check(); }
// Frische Installation ohne Benutzer: zur Ersteinrichtung
if ($p !== 'setup' && $p !== 'cron' && !setting('setup_done') && !db_val('SELECT COUNT(*) FROM users')) { redirect('setup'); }

switch ($p) {

/* ================= LOGIN ================= */
case 'login':
    if (me()) { redirect('dashboard'); }
    $error = '';
    if ($post) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $pass  = (string) ($_POST['password'] ?? '');
        if (login_blocked($email)) {
            $error = t('Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.');
        } else {
            $u = db_one('SELECT * FROM users WHERE LOWER(email) = ?', [$email]);
            if ($u && (int) $u['active'] && $u['password_hash'] && password_verify($pass, $u['password_hash'])) {
                login_ok($email);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) { db_update('users', (int) $u['id'], ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]); $u = db_one('SELECT * FROM users WHERE id = ?', [$u['id']]); }
                login_as($u);
                $back = (string) ($_SESSION['after_login'] ?? ''); unset($_SESSION['after_login']);
                if ($back !== '' && preg_match('/^index\.php\?p=[a-z_]+(&[\w=&%-]*)?$/', $back)) { header('Location: ' . $back); exit; }
                redirect('dashboard');
            }
            login_failed($email);
            password_verify($pass, '$2y$10$e/675A0WDX.Mbm3h.ksy/.JaiKnE3AFSCbC4D5HZI8JRZbd2/IWWq'); // gleiche Antwortzeit
            $error = ($u && !$u['password_hash'] && (int) $u['active'])
                ? t('Du hast noch kein Passwort. Bitte öffne den Link aus deiner Einladungsmail oder klicke auf „Passwort vergessen?“.')
                : t('E-Mail oder Passwort stimmt nicht.');
        }
    }
    bare('login', compact('error'));

case 'forgot':
    if (me()) { redirect('dashboard'); }
    $done = false;
    if ($post) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!login_blocked($email)) {
            login_failed($email);   // zaehlt mit, damit niemand Mails in Massen ausloest
            $u = db_one('SELECT * FROM users WHERE LOWER(email) = ? AND active = 1', [$email]);
            if ($u) { send_reset($u); }
        }
        $done = true;   // immer gleiche Antwort – verraet nicht, ob es die Adresse gibt
    }
    bare('forgot', compact('done'));

case 'password':   // Passwort festlegen (Einladung) oder neu setzen (vergessen)
    $tok = (string) ($_GET['t'] ?? '');
    $u = token_user($tok);
    $error = '';
    if ($u && $post) {
        $pw = (string) ($_POST['password'] ?? '');
        $error = pw_problem($pw, (string) ($_POST['password2'] ?? '')) ?? '';
        if ($error === '') {
            $row = ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)];
            if (trim((string) ($_POST['phone'] ?? '')) !== '') { $row['phone'] = mb_substr(trim((string) $_POST['phone']), 0, 60); }
            db_update('users', (int) $u['id'], $row);
            token_clear((int) $u['id']);
            login_ok($u['email']);
            login_as(db_one('SELECT * FROM users WHERE id = ?', [$u['id']]));
            flash($u['token_purpose'] === 'invite' ? t('Willkommen in der Crew! Dein Konto ist bereit.') : t('Neues Passwort gespeichert.'));
            redirect('dashboard');
        }
    }
    bare('password', compact('u', 'error', 'tok'));

/* ================= Ueber Event-Link: anmelden oder Konto erstellen ================= */
case 'join':
    $id = (int) ($_GET['id'] ?? 0); $k = (string) ($_GET['k'] ?? '');
    $ev = db_one("SELECT * FROM events WHERE id = ? AND status = 'active'", [$id]);
    $valid = $ev && self_register_on() && event_key_ok($ev, $k);
    if (me()) { redirect('info', ['id' => $id]); }
    if (!$valid) { flash(t('Dieser Link ist nicht (mehr) gültig. Bitte melde dich an oder frag den Event-Manager nach einem neuen Link.'), 'warn'); redirect('login'); }
    $_SESSION['after_login'] = url('info', ['id' => $id]);
    $error = ''; $tab = 'new';
    if ($post && ($_POST['a'] ?? '') === 'register') {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $name = trim((string) ($_POST['name'] ?? ''));
        $pw = (string) ($_POST['password'] ?? '');
        if (register_blocked()) { $error = t('Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.'); }
        elseif (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = t('Bitte Vor- und Nachname und eine gültige E-Mail eingeben.'); }
        elseif ($err = pw_problem($pw, (string) ($_POST['password2'] ?? ''))) { $error = $err; }
        elseif (empty($_POST['consent'])) { $error = t('Bitte bestätige, dass deine Daten für die Team-Planung genutzt werden dürfen.'); }
        elseif (db_one('SELECT id FROM users WHERE LOWER(email) = ?', [$email])) { $error = t('Zu dieser E-Mail gibt es schon ein Konto. Bitte melde dich an – oder nutze „Passwort vergessen?“.'); $tab = 'login'; }
        else {
            register_count();
            $l = (string) ($_POST['lang'] ?? '');
            $uid = db_insert('users', ['email' => $email, 'name' => mb_substr($name, 0, 190), 'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 60),
                'role' => 'staff', 'active' => 1, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'notes' => '', 'created_at' => now(),
                'lang' => isset(LANGS[$l]) ? $l : lang(), 'source' => 'event:' . $id]);
            login_as(db_one('SELECT * FROM users WHERE id = ?', [$uid]));
            unset($_SESSION['after_login']);
            notify_self_registered($uid, $id);
            flash(t('Willkommen in der Crew! Such dir jetzt deine Schicht aus.'));
            redirect('info', ['id' => $id]);
        }
    } elseif ($post && ($_POST['a'] ?? '') === 'login') {
        $tab = 'login';
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (login_blocked($email)) { $error = t('Zu viele Versuche. Bitte in 15 Minuten erneut versuchen.'); }
        else {
            $u = db_one('SELECT * FROM users WHERE LOWER(email) = ?', [$email]);
            if ($u && (int) $u['active'] && $u['password_hash'] && password_verify((string) ($_POST['password'] ?? ''), $u['password_hash'])) {
                login_ok($email); login_as($u); unset($_SESSION['after_login']); redirect('info', ['id' => $id]);
            }
            login_failed($email);
            $error = t('E-Mail oder Passwort stimmt nicht.');
        }
    }
    $shiftsOpen = shifts_with_counts('s.event_id = ? AND s.released = 1 AND s.start_at >= ?', [$id, date('Y-m-d H:i')]);
    $flyerShifts = shifts_with_counts('s.event_id = ? AND s.released = 1', [$id]);
    bare('join', compact('ev', 'k', 'error', 'tab', 'shiftsOpen', 'flyerShifts'));

case 'lang':   // Sprache umschalten (LB / DE / FR)
    $l = (string) ($_GET['l'] ?? '');
    if (isset(LANGS[$l])) {
        $_SESSION['lang'] = $l;
        setcookie('ec_lang', $l, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
        if ($u = me()) { db_update('users', (int) $u['id'], ['lang' => $l]); }
    }
    $back = (string) ($_GET['back'] ?? '');
    if (preg_match('/^index\.php\?p=[a-z_]+(&[\w=&%.-]*)?$/', $back) && !str_contains($back, 'p=lang')) { header('Location: ' . $back); exit; }
    redirect(me() ? 'dashboard' : 'login');

case 'logout':
    $_SESSION = [];
    session_destroy();
    redirect('login');

/* ================= DASHBOARD ================= */
case 'dashboard':
    $u = require_login();
    $nowS = date('Y-m-d H:i');
    $news = db_all('SELECT n.*, e.title AS event_title FROM news n LEFT JOIN events e ON e.id = n.event_id ORDER BY n.pinned DESC, n.created_at DESC LIMIT 3');
    if (role_is_manager($u['role'])) {
        $upcoming = db_all("SELECT e.*,
                (SELECT COALESCE(SUM(needed),0) FROM shifts s WHERE s.event_id = e.id) AS needed,
                (SELECT COUNT(*) FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE s.event_id = e.id AND a.status = 'approved') AS filled,
                (SELECT COUNT(*) FROM shifts s WHERE s.event_id = e.id) AS shift_count
            FROM events e WHERE e.status = 'active' AND COALESCE(e.end_at, e.start_at, '9999') >= ? ORDER BY e.start_at LIMIT 8", [$nowS]);
        $pending = db_all("SELECT a.*, u.name, s.position, s.start_at, s.end_at, s.needed, s.event_id, e.title AS event_title,
                (SELECT COUNT(*) FROM assignments x WHERE x.shift_id = s.id AND x.status = 'approved') AS approved
            FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id
            WHERE a.status = 'pending' ORDER BY s.start_at LIMIT 30");
        $stats = [
            'events'  => (int) db_val("SELECT COUNT(*) FROM events WHERE status = 'active' AND COALESCE(end_at, start_at, '9999') >= ?", [$nowS]),
            'open'    => (int) db_val("SELECT COALESCE(SUM(s.needed - (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'approved')),0) FROM shifts s WHERE s.start_at >= ?", [$nowS]),
            'pending' => count($pending),
            'invited' => (int) db_val("SELECT COUNT(*) FROM users WHERE active = 1 AND password_hash IS NULL AND role <> 'superadmin'"),
        ];
        view('admin_dashboard', compact('upcoming', 'pending', 'stats', 'news'), t('Hallo %s', explode(' ', $u['name'])[0]) . ' 👋', t('Übersicht über Events, Schichten und dein Team'));
    }
    $open = shifts_with_counts("s.released = 1 AND s.start_at >= ? AND e.status = 'active' AND NOT EXISTS (SELECT 1 FROM assignments a WHERE a.shift_id = s.id AND a.user_id = ? AND a.status IN ('pending','approved','rejected'))", [$nowS, $u['id']]);
    $open = array_values(array_filter($open, fn($s) => $s['approved'] < $s['needed']));
    $mine = db_all("SELECT a.*, s.position, s.start_at, s.end_at, s.event_id, e.title AS event_title, e.location, e.image
        FROM assignments a JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id
        WHERE a.user_id = ? AND a.status IN ('pending','approved') AND s.end_at >= ? ORDER BY s.start_at", [$u['id'], $nowS]);
    $events = db_all("SELECT e.* FROM events e WHERE e.status = 'active' AND COALESCE(e.end_at, e.start_at, '9999') >= ?
        AND EXISTS (SELECT 1 FROM shifts s WHERE s.event_id = e.id AND s.released = 1) ORDER BY e.start_at LIMIT 6", [$nowS]);
    view('staff_dashboard', compact('open', 'mine', 'events', 'news'), t('Hallo %s', explode(' ', $u['name'])[0]) . ' 👋', t('Deine Einsätze bei der EventCrew-Family'));

/* ================= EVENTS (Admin) ================= */
case 'events':
    require_admin();
    if ($post && ($_POST['a'] ?? '') === 'create') {
        $row = event_form();
        if ($row['title'] === '' || !$row['start_at']) { flash(t('Titel und Datum (TT.MM.JJJJ) sind Pflicht.'), 'err'); redirect('events'); }
        $fl = (array) cfg('flyer', []);
        $row['contact_name'] = $row['contact_name'] ?: (string) ($fl['contact'] ?? '');
        $row['contact_phone'] = $row['contact_phone'] ?: (string) ($fl['phone'] ?? '');
        $id = db_insert('events', $row + ['status' => 'active', 'image' => '', 'created_at' => now()]);
        if ($img = save_upload_image('image', 'ev' . $id)) { db_update('events', $id, ['image' => $img]); }
        flash(t('Event angelegt. Jetzt Schichten hinzufügen.')); redirect('event', ['id' => $id]);
    }
    $show = ($_GET['show'] ?? 'upcoming') === 'past' ? 'past' : 'upcoming';
    $nowS = date('Y-m-d H:i');
    $cond = $show === 'past' ? "COALESCE(e.end_at, e.start_at) < ?" : "COALESCE(e.end_at, e.start_at, '9999') >= ?";
    $events = db_all("SELECT e.*,
            (SELECT COALESCE(SUM(needed),0) FROM shifts s WHERE s.event_id = e.id) AS needed,
            (SELECT COUNT(*) FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE s.event_id = e.id AND a.status = 'approved') AS filled,
            (SELECT COUNT(*) FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE s.event_id = e.id AND a.status = 'pending') AS pending
        FROM events e WHERE $cond ORDER BY e.start_at " . ($show === 'past' ? 'DESC' : 'ASC') . " LIMIT 200", [$nowS]);
    $fl = (array) cfg('flyer', []);
    view('events', compact('events', 'show', 'fl'), t('Events'), t('Lege Events mit allen Infos an, plane Schichten und erstelle Flyer und Team-Plan.'));

case 'event':
    $admin = require_admin();
    $id = (int) ($_GET['id'] ?? 0);
    $ev = db_one('SELECT * FROM events WHERE id = ?', [$id]);
    if (!$ev) { flash(t('Event nicht gefunden.'), 'err'); redirect('events'); }
    if ($post) {
        $a = $_POST['a'] ?? '';
        if ($a === 'shift_save') {
            $sid = (int) ($_POST['shift_id'] ?? 0);
            $day = parse_date_lu((string) $_POST['day']); $t1 = parse_time_lu((string) $_POST['start']); $t2 = parse_time_lu((string) $_POST['end']);
            if (!$day || !$t1 || !$t2) { flash(t('Bitte Datum als TT.MM.JJJJ und Uhrzeit als HH:MM (24 Std.) eingeben.'), 'err'); redirect('event', ['id' => $id] + ($sid ? ['edit' => $sid] : [])); }
            $days = event_days($ev);
            if ($days && !in_array($day, $days, true)) { flash(t('Hinweis: Der %s liegt nicht im Zeitraum des Events.', lu_date($day)), 'warn'); }
            $start = "$day $t1"; $end = "$day $t2";
            if (strtotime($end) <= strtotime($start)) { $end = date('Y-m-d H:i', strtotime($end . ' +1 day')); }
            $row = ['position' => trim((string) $_POST['position']) ?: 'Allgemein', 'start_at' => date('Y-m-d H:i', strtotime($start)), 'end_at' => date('Y-m-d H:i', strtotime($end)),
                'needed' => max(1, min(500, (int) $_POST['needed'])), 'released' => !empty($_POST['released']) ? 1 : 0, 'notes' => trim((string) ($_POST['notes'] ?? ''))];
            if ($sid) { db_exec('UPDATE shifts SET position=?, start_at=?, end_at=?, needed=?, released=?, notes=? WHERE id = ? AND event_id = ?', [...array_values($row), $sid, $id]); flash(t('Schicht gespeichert.')); }
            elseif (!empty($_POST['all_days']) && count($days) > 1) {
                $len = strtotime($row['end_at']) - strtotime($row['start_at']);
                foreach ($days as $d) {
                    $s0 = $d . ' ' . substr($row['start_at'], 11, 5);
                    db_insert('shifts', ['start_at' => $s0, 'end_at' => date('Y-m-d H:i', strtotime($s0) + $len)] + $row + ['event_id' => $id, 'created_at' => now()]);
                }
                flash(t('Schicht an allen %d Tagen angelegt.', count($days)));
            }
            else { db_insert('shifts', $row + ['event_id' => $id, 'created_at' => now()]); flash(t('Schicht angelegt.')); }
            if ($row['released'] && !empty($_POST['notify'])) { notify_shifts_released($id); }
        } elseif ($a === 'shift_release') {
            db_exec('UPDATE shifts SET released = ? WHERE id = ? AND event_id = ?', [(int) $_POST['v'], (int) $_POST['shift_id'], $id]);
            flash((int) $_POST['v'] ? t('Schicht freigegeben – das Team kann sich jetzt melden.') : t('Freigabe zurückgezogen.'));
        } elseif ($a === 'release_all') {
            db_exec('UPDATE shifts SET released = 1 WHERE event_id = ?', [$id]); flash(t('Alle Schichten freigegeben.'));
        } elseif ($a === 'notify') {
            setting_set('notify_ev_' . $id, '0');
            notify_shifts_released($id);
            mail_enabled() ? flash(t('Info an alle aus dem Team gesendet (in BCC).')) : flash(t('E-Mail ist noch nicht eingerichtet (Einstellungen → E-Mail).'), 'warn');
        } elseif ($a === 'new_key') {
            event_join_key($id, true); flash(t('Neuer Link und QR-Code erzeugt. Der alte Link funktioniert nicht mehr – Flyer neu ausdrucken.'), 'warn');
        } elseif ($a === 'shift_delete') {
            $sid = (int) $_POST['shift_id'];
            db_exec('DELETE FROM assignments WHERE shift_id = ?', [$sid]); db_exec('DELETE FROM shifts WHERE id = ? AND event_id = ?', [$sid, $id]); flash(t('Schicht gelöscht.'));
        } elseif ($a === 'assign') {
            $sid = (int) $_POST['shift_id']; $uid = (int) $_POST['user_id'];
            $sh = db_one('SELECT * FROM shifts WHERE id = ? AND event_id = ?', [$sid, $id]);
            if ($sh && $uid) {
                $ex = db_one('SELECT * FROM assignments WHERE shift_id = ? AND user_id = ?', [$sid, $uid]);
                if ($ex) { db_update('assignments', (int) $ex['id'], ['status' => 'approved', 'updated_at' => now()]); $aid = (int) $ex['id']; }
                else { $aid = db_insert('assignments', ['shift_id' => $sid, 'user_id' => $uid, 'status' => 'approved', 'note' => 'vom Event-Manager eingeteilt', 'created_at' => now(), 'updated_at' => now()]); }
                notify_assignment_status($aid, 'assigned');
                flash(t('Eingeteilt.'));
            }
        } elseif (in_array($a, ['approve', 'reject', 'remove'], true)) {
            $as = db_one('SELECT a.*, s.needed, s.event_id FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE a.id = ?', [(int) $_POST['aid']]);
            if ($as && (int) $as['event_id'] === $id) {
                $st = ['approve' => 'approved', 'reject' => 'rejected', 'remove' => 'withdrawn'][$a];
                db_update('assignments', (int) $as['id'], ['status' => $st, 'updated_at' => now()]);
                notify_assignment_status((int) $as['id'], ['approve' => 'approved', 'reject' => 'rejected', 'remove' => 'removed'][$a]);
                if ($a === 'approve' && (int) db_val("SELECT COUNT(*) FROM assignments WHERE shift_id = ? AND status = 'approved'", [$as['shift_id']]) > (int) $as['needed']) {
                    flash(t('Bestätigt – Achtung: die Schicht ist jetzt überbesetzt.'), 'warn');
                } else { flash(['approve' => t('Anmeldung bestätigt.'), 'reject' => t('Anmeldung abgelehnt.'), 'remove' => t('Aus der Schicht genommen.')][$a]); }
            }
            if (($_POST['back'] ?? '') === 'dashboard') { redirect('dashboard'); }
        } elseif ($a === 'event_save') {
            $row = event_form($ev);
            if ($row['title'] === '') { $row['title'] = $ev['title']; }
            if (!empty($_POST['remove_image'])) { $row['image'] = ''; }
            if ($img = save_upload_image('image', 'ev' . $id)) { $row['image'] = $img; }
            if (array_key_exists('image', $row) && $ev['image'] && $row['image'] !== $ev['image']) { @unlink(DATA_DIR . '/uploads/' . basename((string) $ev['image'])); }
            $row['status'] = !empty($_POST['hidden']) ? 'hidden' : 'active';
            db_update('events', $id, $row); flash(t('Event gespeichert.'));
        } elseif ($a === 'event_delete') {
            db_exec('DELETE FROM assignments WHERE shift_id IN (SELECT id FROM shifts WHERE event_id = ?)', [$id]);
            db_exec('DELETE FROM shifts WHERE event_id = ?', [$id]);
            if ($ev['image']) { @unlink(DATA_DIR . '/uploads/' . basename((string) $ev['image'])); }
            db_exec('DELETE FROM events WHERE id = ?', [$id]);
            flash(t('Event gelöscht.')); redirect('events');
        }
        redirect('event', ['id' => $id]);
    }
    $shifts = shifts_with_counts('s.event_id = ?', [$id]);
    $people = [];
    foreach (db_all("SELECT a.*, u.name, u.phone, u.email FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id WHERE s.event_id = ? AND a.status IN ('pending','approved','withdrawn') ORDER BY a.status, u.name", [$id]) as $r) {
        $people[$r['shift_id']][] = $r;
    }
    $staff = db_all("SELECT id, name FROM users WHERE active = 1 AND password_hash IS NOT NULL AND " . hide_super_sql() . " ORDER BY name");
    $edit = isset($_GET['edit']) ? db_one('SELECT * FROM shifts WHERE id = ? AND event_id = ?', [(int) $_GET['edit'], $id]) : null;
    $positions = array_column(db_all('SELECT DISTINCT position FROM shifts ORDER BY position'), 'position');
    $share = invite_text($ev, $shifts);
    view('event', compact('ev', 'shifts', 'people', 'staff', 'edit', 'positions', 'share'), $ev['title'], ev_when($ev) . ($ev['location'] ? ' · ' . $ev['location'] : ''),
        '<a class="btn light" href="' . e(url('events')) . '">← ' . e(t('Alle Events')) . '</a> <a class="btn light" href="' . e(url('info', ['id' => $id])) . '">' . e(t('So sieht es das Team')) . '</a>');

case 'flyer':
case 'plan':
    $id = (int) ($_GET['id'] ?? 0);
    $ev = db_one('SELECT * FROM events WHERE id = ?', [$id]);
    // Team-Plan nur Event-Manager; Flyer auch Crew und alle mit gueltigem Event-Link
    if ($p === 'plan' || !$ev || $ev['status'] !== 'active' || (!me() && !event_key_ok($ev, (string) ($_GET['k'] ?? '')))) { require_admin(); }
    if (!$ev) { redirect('events'); }
    $pl = isset(LANGS[(string) ($_GET['l'] ?? '')]) ? (string) $_GET['l'] : lang();
    [$bin, $name] = with_lang($pl, fn() => [
        $p === 'flyer' ? flyer_pdf($id) : plan_pdf($id),
        ($p === 'flyer' ? 'Flyer-' : file_slug(t('Team-Plan')) . '-') . file_slug($ev['title']) . ($ev['start_at'] ? '-' . date('Y-m-d', strtotime($ev['start_at'])) : '') . '-' . strtoupper($pl) . '.pdf',
    ]);
    pdf_send($bin, $name, !empty($_GET['dl']));

case 'qr':   // QR-Code als SVG (zum Herunterladen, z. B. fuer Social Media)
    require_admin();
    $id = (int) ($_GET['id'] ?? 0);
    header('Content-Type: image/svg+xml');
    if (!empty($_GET['dl'])) { header('Content-Disposition: attachment; filename="QR-Event-' . $id . '.svg"'); }
    echo qr_svg(event_link($id), 600); exit;

case 'img':   // Event-Bilder: angemeldet oder mit gueltigem Event-Link
    $f = DATA_DIR . '/uploads/' . basename((string) ($_GET['f'] ?? ''));
    if (!me()) {
        $iev = db_one("SELECT * FROM events WHERE image = ? AND status = 'active'", [basename($f)]);
        if (!$iev || !event_key_ok($iev, (string) ($_GET['k'] ?? ''))) { http_response_code(403); exit; }
    }
    if (!preg_match('/^ev\d+-[\w-]+\.jpg$/', basename($f)) || !is_file($f)) { http_response_code(404); exit; }
    header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=86400');
    readfile($f); exit;

/* ================= Event-Infos + Anmeldung (Team) ================= */
case 'info':
    $u = me();
    if (!$u) {
        $k = (string) ($_GET['k'] ?? '');
        $_SESSION['after_login'] = url('info', ['id' => (int) ($_GET['id'] ?? 0)]);
        // Ueber QR-Code/Link des Events: Seite zum Anmelden oder Konto erstellen
        if ($k !== '' && self_register_on()) { redirect('join', ['id' => (int) ($_GET['id'] ?? 0), 'k' => $k]); }
        flash(t('Bitte melde dich an, um alle Infos zu sehen und dich einzutragen.'), 'warn'); redirect('login');
    }
    $id = (int) ($_GET['id'] ?? 0);
    $ev = db_one("SELECT * FROM events WHERE id = ?" . (role_is_manager($u['role']) ? '' : " AND status = 'active'"), [$id]);
    if (!$ev) { flash(t('Dieses Event gibt es nicht (mehr).'), 'err'); redirect('dashboard'); }
    $shifts = shifts_with_counts('s.event_id = ? AND s.released = 1', [$id]);
    $mineSt = [];
    foreach (db_all('SELECT a.shift_id, a.status FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE a.user_id = ? AND s.event_id = ?', [$u['id'], $id]) as $r) { $mineSt[$r['shift_id']] = $r['status']; }
    $names = [];
    foreach (db_all("SELECT a.shift_id, u.name FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id WHERE s.event_id = ? AND a.status = 'approved' ORDER BY u.name", [$id]) as $r) {
        $parts = preg_split('/\s+/', trim($r['name'])); $names[$r['shift_id']][] = $parts[0] . (count($parts) > 1 ? ' ' . mb_substr(end($parts), 0, 1) . '.' : '');
    }
    view('info', compact('ev', 'shifts', 'mineSt', 'names'), $ev['title'], ev_when($ev) . ($ev['location'] ? ' · ' . $ev['location'] : ''),
        role_is_manager($u['role']) ? '<a class="btn light" href="' . e(url('event', ['id' => $id])) . '">← ' . e(t('Zur Planung')) . '</a>' : '<a class="btn light" href="' . e(url('shifts')) . '">← ' . e(t('Alle offenen Schichten')) . '</a>');

/* ================= Schichten (Team) ================= */
case 'shifts':
    $u = require_login();
    $nowS = date('Y-m-d H:i');
    if ($post) {
        $sid = (int) $_POST['shift_id'];
        $sh = db_one("SELECT s.*, (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'approved') AS approved FROM shifts s JOIN events e ON e.id = s.event_id WHERE s.id = ? AND e.status = 'active'", [$sid]);
        $ex = $sh ? db_one('SELECT * FROM assignments WHERE shift_id = ? AND user_id = ?', [$sid, $u['id']]) : null;
        if (($_POST['a'] ?? '') === 'apply') {
            if (!$sh || !$sh['released'] || $sh['start_at'] < $nowS) { flash(t('Diese Schicht ist nicht (mehr) offen.'), 'err'); }
            elseif ($sh['approved'] >= $sh['needed']) { flash(t('Diese Schicht ist leider schon voll.'), 'err'); }
            elseif ($ex && in_array($ex['status'], ['pending', 'approved'], true)) { flash(t('Du bist bereits gemeldet.'), 'warn'); }
            elseif ($ex && $ex['status'] === 'rejected') { flash(t('Für diese Schicht wurdest du bereits abgelehnt.'), 'err'); }
            else {
                $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 250);
                if ($ex) { db_update('assignments', (int) $ex['id'], ['status' => 'pending', 'note' => $note, 'updated_at' => now()]); $aid = (int) $ex['id']; }
                else { $aid = db_insert('assignments', ['shift_id' => $sid, 'user_id' => $u['id'], 'status' => 'pending', 'note' => $note, 'created_at' => now(), 'updated_at' => now()]); }
                notify_new_application($aid);
                flash(t('Danke! Deine Meldung ist eingegangen – der Event-Manager bestätigt sie.'));
            }
        } elseif (($_POST['a'] ?? '') === 'withdraw' && $ex) {
            if ($ex['status'] === 'approved' && strtotime($sh['start_at']) - time() < 48 * 3600) { flash(t('Bestätigte Einsätze kannst du weniger als 48 Std. vorher nur über den Event-Manager absagen.'), 'err'); }
            elseif (in_array($ex['status'], ['pending', 'approved'], true)) { db_update('assignments', (int) $ex['id'], ['status' => 'withdrawn', 'updated_at' => now()]); flash(t('Du hast dich abgemeldet.')); }
        }
        $back = (string) ($_POST['back'] ?? '');
        if ($back === 'dashboard') { redirect('dashboard'); }
        if ($sh && $back === 'info') { redirect('info', ['id' => $sh['event_id']]); }
        redirect('shifts');
    }
    $all = shifts_with_counts("s.released = 1 AND s.start_at >= ? AND e.status = 'active'", [$nowS]);
    $mineSt = [];
    foreach (db_all('SELECT shift_id, status FROM assignments WHERE user_id = ?', [$u['id']]) as $r) { $mineSt[$r['shift_id']] = $r['status']; }
    $byEvent = [];
    foreach ($all as $s) { $byEvent[$s['event_id']]['event'] = $s; $byEvent[$s['event_id']]['shifts'][] = $s; }
    view('shifts', compact('byEvent', 'mineSt'), t('Offene Schichten'), t('Melde dich für freigegebene Schichten – der Event-Manager bestätigt deine Meldung.'));

case 'mine':
    $u = require_login();
    $rows = db_all("SELECT a.*, s.position, s.start_at, s.end_at, s.event_id, e.title AS event_title, e.location
        FROM assignments a JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id
        WHERE a.user_id = ? ORDER BY s.start_at DESC LIMIT 300", [$u['id']]);
    view('mine', compact('rows'), t('Meine Einsätze'), t('Alle deine Meldungen und Einsätze'));

/* ================= Neuigkeiten ================= */
case 'news':
    $u = require_login();
    $manager = role_is_manager($u['role']);
    if ($post) {
        require_admin();
        $a = $_POST['a'] ?? '';
        $nid = (int) ($_POST['id'] ?? 0);
        if ($a === 'save') {
            $row = ['title' => mb_substr(trim((string) $_POST['title']), 0, 255), 'body' => trim((string) $_POST['body']),
                'event_id' => (int) ($_POST['event_id'] ?? 0) ?: null, 'pinned' => !empty($_POST['pinned']) ? 1 : 0, 'updated_at' => now()];
            if ($row['title'] === '' || $row['body'] === '') { flash(t('Bitte Titel und Text ausfüllen.'), 'err'); redirect('news', $nid ? ['edit' => $nid] : []); }
            if ($nid) { db_update('news', $nid, $row); flash(t('Neuigkeit gespeichert.')); }
            else { $nid = db_insert('news', $row + ['created_by' => $u['id'], 'created_at' => now()]); flash(t('Neuigkeit veröffentlicht.')); }
            if (!empty($_POST['mail'])) {
                if (!mail_enabled()) { flash(t('E-Mail ist noch nicht eingerichtet – die Neuigkeit steht nur im Portal.'), 'warn'); }
                else { $n = notify_news($nid); $n ? flash(t('Per Mail an %d Personen gesendet (in BCC).', $n)) : flash(t('Die Mail konnte nicht gesendet werden.'), 'err'); }
            }
        } elseif ($a === 'mail' && $nid) {
            if (!mail_enabled()) { flash(t('E-Mail ist noch nicht eingerichtet.'), 'warn'); }
            else { $n = notify_news($nid); $n ? flash(t('Per Mail an %d Personen gesendet (in BCC).', $n)) : flash(t('Die Mail konnte nicht gesendet werden.'), 'err'); }
        } elseif ($a === 'delete' && $nid) {
            db_exec('DELETE FROM news WHERE id = ?', [$nid]); flash(t('Neuigkeit gelöscht.'));
        }
        redirect('news');
    }
    $list = db_all('SELECT n.*, e.title AS event_title, u.name AS author FROM news n LEFT JOIN events e ON e.id = n.event_id LEFT JOIN users u ON u.id = n.created_by ORDER BY n.pinned DESC, n.created_at DESC LIMIT 100');
    $edit = $manager && isset($_GET['edit']) ? db_one('SELECT * FROM news WHERE id = ?', [(int) $_GET['edit']]) : null;
    $evs = $manager ? db_all("SELECT id, title, start_at FROM events WHERE COALESCE(end_at, start_at, '9999') >= ? ORDER BY start_at", [date('Y-m-d', strtotime('-30 days'))]) : [];
    view('news', compact('list', 'edit', 'evs', 'manager'), t('Neuigkeiten'), $manager ? t('Schreib eine Information fürs Team – sie erscheint hier und auf Wunsch per Mail.') : t('Infos vom Event-Manager'));

/* ================= Mein Konto ================= */
case 'account':
    $u = require_login();
    if ($post) {
        if (($_POST['a'] ?? '') === 'profile') {
            $l = (string) ($_POST['lang'] ?? '');
            db_update('users', (int) $u['id'], ['name' => mb_substr(trim((string) $_POST['name']), 0, 190) ?: $u['name'], 'phone' => mb_substr(trim((string) $_POST['phone']), 0, 60), 'lang' => isset(LANGS[$l]) ? $l : '']);
            if (isset(LANGS[$l])) { $_SESSION['lang'] = $l; }
            flash(t('Gespeichert.'));
        } elseif (($_POST['a'] ?? '') === 'password') {
            if (!password_verify((string) $_POST['current'], (string) $u['password_hash'])) { flash(t('Dein aktuelles Passwort stimmt nicht.'), 'err'); }
            elseif ($err = pw_problem((string) $_POST['password'], (string) $_POST['password2'])) { flash($err, 'err'); }
            else {
                db_update('users', (int) $u['id'], ['password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT)]);
                login_as(db_one('SELECT * FROM users WHERE id = ?', [$u['id']]));
                flash(t('Neues Passwort gespeichert. Andere Geräte sind jetzt abgemeldet.'));
            }
        }
        redirect('account');
    }
    view('account', compact('u'), t('Mein Konto'), $u['email']);

/* ================= Team (Admin) ================= */
case 'staff':
    $admin = require_admin();
    if ($post && ($_POST['a'] ?? '') === 'invite') {
        $email = strtolower(trim((string) $_POST['email']));
        $name = trim((string) $_POST['name']);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') { flash(t('Bitte Name und gültige E-Mail eingeben.'), 'err'); redirect('staff'); }
        if (db_one('SELECT id FROM users WHERE LOWER(email) = ?', [$email])) { flash(t('%s ist bereits im Team.', $email), 'warn'); redirect('staff'); }
        $id = db_insert('users', ['email' => $email, 'name' => mb_substr($name, 0, 190), 'phone' => mb_substr(trim((string) ($_POST['phone'] ?? '')), 0, 60),
            'role' => allowed_role((string) ($_POST['role'] ?? '')), 'active' => 1, 'notes' => '', 'created_at' => now(),
            'lang' => isset(LANGS[(string) ($_POST['lang'] ?? '')]) ? (string) $_POST['lang'] : default_lang()]);
        $r = send_invite($id, $admin['name']);
        if ($r['sent']) { flash(t('Einladung an %s gesendet.', $email)); }
        else { $_SESSION['invite_link'] = [$id, $r['link']]; flash(t('Person angelegt, aber die Mail ging nicht raus (E-Mail eingerichtet?). Gib ihr den Link unten selbst weiter.'), 'warn'); }
        redirect('staff_edit', ['id' => $id]);
    }
    $list = db_all("SELECT u.*,
            (SELECT COUNT(*) FROM assignments a JOIN shifts s ON s.id = a.shift_id WHERE a.user_id = u.id AND a.status = 'approved' AND s.start_at >= ?) AS upcoming,
            (SELECT COUNT(*) FROM assignments a WHERE a.user_id = u.id AND a.status = 'approved') AS total
        FROM users u WHERE " . hide_super_sql('u') . " ORDER BY u.active DESC, CASE u.role WHEN 'superadmin' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END, u.name", [date('Y-m-d H:i')]);
    view('staff', compact('list'), t('Team'), t('Nur eingeladene Personen haben Zugang. Sie bekommen eine Mail und legen ihr Passwort selbst fest.'));

case 'staff_edit':
    $admin = require_admin();
    $id = (int) ($_GET['id'] ?? 0);
    $s = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$s || ($s['role'] === 'superadmin' && !is_super())) { redirect('staff'); }
    if ($post) {
        $a = $_POST['a'] ?? 'save';
        if ($a === 'save') {
            $email = strtolower(trim((string) $_POST['email']));
            $row = ['name' => trim((string) $_POST['name']) ?: $s['name'], 'phone' => trim((string) $_POST['phone']), 'notes' => trim((string) $_POST['notes']),
                'lang' => isset(LANGS[(string) ($_POST['lang'] ?? '')]) ? (string) $_POST['lang'] : ''];
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== strtolower($s['email'])) {
                if (db_one('SELECT id FROM users WHERE LOWER(email) = ? AND id <> ?', [$email, $id])) { flash(t('Diese E-Mail wird schon verwendet.'), 'err'); redirect('staff_edit', ['id' => $id]); }
                $row['email'] = $email;
            }
            if ($id !== (int) $admin['id']) { $row['role'] = allowed_role((string) ($_POST['role'] ?? '')); $row['active'] = !empty($_POST['active']) ? 1 : 0; }
            db_update('users', $id, $row);
            flash(t('Gespeichert.'));
        } elseif ($a === 'invite') {
            $r = send_invite($id, $admin['name']);
            if ($r['sent']) { flash(t('Einladung erneut gesendet. Der Link gilt %d Tage.', INVITE_DAYS)); }
            else { $_SESSION['invite_link'] = [$id, $r['link']]; flash(t('Mail ging nicht raus. Gib den Link unten selbst weiter.'), 'warn'); }
        } elseif ($a === 'reset') {
            $link = token_issue($id, 'reset');
            $ok = send_reset(db_one('SELECT * FROM users WHERE id = ?', [$id]));
            if ($ok) { flash(t('Link zum Zurücksetzen gesendet.')); } else { $_SESSION['invite_link'] = [$id, $link]; flash(t('Mail ging nicht raus. Gib den Link unten selbst weiter.'), 'warn'); }
        } elseif ($a === 'delete' && $id !== (int) $admin['id']) {
            redirect('staff_edit', ['id' => $id, 'del' => 1]);   // erst Bestaetigung auf der Seite anzeigen
        } elseif ($a === 'delete_confirmed' && $id !== (int) $admin['id'] && (string) ($_POST['confirm_email'] ?? '') === (string) $s['email']) {
            db_exec('DELETE FROM assignments WHERE user_id = ?', [$id]);
            db_exec('DELETE FROM users WHERE id = ?', [$id]);
            flash(t('Person gelöscht.')); redirect('staff');
        }
        redirect('staff_edit', ['id' => $id]);
    }
    $link = null;
    if (!empty($_SESSION['invite_link']) && (int) $_SESSION['invite_link'][0] === $id) { $link = $_SESSION['invite_link'][1]; unset($_SESSION['invite_link']); }
    $hist = db_all("SELECT a.*, s.position, s.start_at, e.title AS event_title FROM assignments a JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id WHERE a.user_id = ? ORDER BY s.start_at DESC LIMIT 50", [$id]);
    $askDelete = !empty($_GET['del']) && $id !== (int) $admin['id'];
    view('staff_edit', compact('s', 'hist', 'admin', 'link', 'askDelete'), $s['name'], $s['email'], '<a class="btn light" href="' . e(url('staff')) . '">← ' . e(t('Ganzes Team')) . '</a>');

/* ================= Einstellungen ================= */
case 'settings':
    $admin = require_admin();
    $tab = preg_replace('/[^a-z0-9]/', '', (string) ($_GET['tab'] ?? 'allgemein')) ?: 'allgemein';
    if (!cfg('cron_key')) { cfg_set('cron_key', bin2hex(random_bytes(20))); }
    $superTabs = ['email', 'updates'];
    if (in_array($tab, $superTabs, true) && !is_super()) { redirect('settings'); }
    if ($post) {
        $a = $_POST['a'] ?? '';
        if (!is_super() && (in_array($a, ['mail', 'mailtest', 'update_save', 'update_check', 'update_install', 'update_rollback', 'cron_regen'], true))) { http_response_code(403); flash(t('Nur für den Administrator.'), 'err'); redirect('settings'); }
        $str = fn($k) => trim((string) ($_POST[$k] ?? ''));
        $emails = fn($k) => array_values(array_filter(array_map(fn($x) => strtolower(trim($x)), preg_split('/[\s,;]+/', $str($k))), fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL)));
        if ($a === 'general') {
            cfg_set('app_name', $str('app_name') ?: 'EventCrew-Family Team');
            cfg_set('base_url', rtrim($str('base_url'), '/'));
            if (isset(LANGS[$str('default_lang')])) { cfg_set('default_lang', $str('default_lang')); }
            cfg_set('self_register', !empty($_POST['self_register']));
            flash(t('Gespeichert.'));
        } elseif ($a === 'mail') {
            $old = (array) (cfg_raw('graph') ?? []);
            $g = [
                'enabled' => !empty($_POST['enabled']), 'tenant_id' => $str('tenant_id'), 'client_id' => $str('client_id'),
                'client_secret' => $str('client_secret') !== '' ? secret_seal($str('client_secret')) : ($old['client_secret'] ?? ''),
                'sender' => strtolower($str('sender')), 'reply_to' => strtolower($str('reply_to')), 'admin_notify' => $emails('admin_notify'),
                'save_to_sent' => !empty($_POST['save_to_sent']),
                'mock' => !empty($GLOBALS['CFG']['graph']['mock']),
            ];
            if ($g['enabled'] && (!$g['tenant_id'] || !$g['client_id'] || !$g['client_secret'] || !filter_var($g['sender'], FILTER_VALIDATE_EMAIL))) {
                $g['enabled'] = false; flash(t('Bitte Verzeichnis-ID, Anwendungs-ID, Geheimnis und Absender ausfüllen – E-Mail bleibt bis dahin aus.'), 'warn');
            } else { flash(t('E-Mail-Einstellungen gespeichert.')); }
            cfg_set('graph', $g); setting_set('graph_token', ''); setting_set('mail_last_error', '');
        } elseif ($a === 'mailtest') {
            $ok = send_mail([$admin['email']], t('Testmail') . ' ' . cfg('app_name'), mail_html(t('Es funktioniert ✔'), '<p>' . t('Diese Testmail wurde über Microsoft Graph aus <b>%s</b> gesendet.', e(graph_cfg()['sender'] ?? '')) . '</p>', t('Zum Portal'), abs_url('dashboard')));
            if ($ok) { setting_set('mail_last_error', ''); flash(t('Testmail an %s gesendet.', $admin['email'])); }
            else { flash(t('Versand fehlgeschlagen: %s', setting('mail_last_error') ?: t('E-Mail ist noch nicht aktiviert.')), 'err'); }
        } elseif ($a === 'flyer') {
            cfg_set('flyer', ['headline' => mb_substr($str('headline'), 0, 40), 'footer' => mb_substr($str('footer'), 0, 40), 'contact' => $str('contact'), 'phone' => $str('phone')]);
            if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
                $img = @imagecreatefromstring((string) file_get_contents($_FILES['logo']['tmp_name']));
                if ($img) {
                    $w = imagesx($img); $h = imagesy($img); $bg = imagecreatetruecolor($w, $h);
                    imagefill($bg, 0, 0, imagecolorallocate($bg, 0, 0, 0));
                    imagecopy($bg, $img, 0, 0, 0, 0, $w, $h); imagejpeg($bg, DATA_DIR . '/logo.jpg', 90);
                } else { flash(t('Logo konnte nicht gelesen werden (PNG/JPG).'), 'err'); }
            }
            if (!empty($_POST['logo_reset'])) { @unlink(DATA_DIR . '/logo.jpg'); }
            flash(t('Flyer-Einstellungen gespeichert.'));
        } elseif ($a === 'loc_save') {
            $lid = (int) ($_POST['loc_id'] ?? 0);
            $url = $str('url'); if ($url !== '' && !preg_match('#^https?://#i', $url)) { $url = 'https://' . $url; }
            $row = ['name' => mb_substr($str('name'), 0, 190), 'address' => mb_substr($str('address'), 0, 255), 'url' => mb_substr($url, 0, 500)];
            if ($row['name'] === '') { flash(t('Bitte einen Namen für den Ort eingeben.'), 'err'); }
            elseif ($lid) { db_update('locations', $lid, $row); flash(t('Ort gespeichert.')); }
            else { $lid = db_insert('locations', $row + ['is_default' => db_val('SELECT COUNT(*) FROM locations') ? 0 : 1, 'created_at' => now()]); flash(t('Ort hinzugefügt.')); }
            if ($lid && !empty($_POST['is_default'])) { db_exec('UPDATE locations SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END', [$lid]); }
        } elseif ($a === 'loc_default') {
            db_exec('UPDATE locations SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END', [(int) $_POST['loc_id']]); flash(t('Standard-Ort geändert.'));
        } elseif ($a === 'loc_delete') {
            db_exec('DELETE FROM locations WHERE id = ?', [(int) $_POST['loc_id']]);
            if (!db_val('SELECT COUNT(*) FROM locations WHERE is_default = 1')) { db_exec('UPDATE locations SET is_default = 1 WHERE id = (SELECT MIN(id) FROM locations)'); }
            flash(t('Ort gelöscht. Bestehende Events behalten ihre Adresse.'));
        } elseif ($a === 'update_save') {
            cfg_set('update_repo', trim(preg_replace('#^https?://github\.com/|\.git$#', '', $str('update_repo')), '/'));
            if ($str('update_token') !== '') { cfg_set('update_token', secret_seal($str('update_token'))); }
            cfg_set('update_auto', !empty($_POST['update_auto']));
            setting_set('update_last_check', '');
            $i = update_check();
            !empty($i['error']) ? flash(t('Gespeichert, aber: %s', $i['error']), 'err') : flash(t('Gespeichert. Neueste Version auf GitHub: %s', $i['version']) . ' – ' . ($i['newer'] ? t('Update verfügbar.') : t('du bist aktuell.')));
        } elseif ($a === 'update_check') {
            $i = update_check();
            !empty($i['error']) ? flash($i['error'], 'err') : flash($i['newer'] ? t('Neue Version %s verfügbar.', $i['version']) : t('Du hast die neueste Version (%s).', app_version()));
        } elseif ($a === 'update_install') {
            @set_time_limit(300);
            $r = update_install(null, $admin['name']);
            flash($r['message'], $r['ok'] ? 'ok' : 'err');
        } elseif ($a === 'update_rollback') {
            $r = update_rollback((string) ($_POST['file'] ?? ''));
            flash($r['message'], $r['ok'] ? 'ok' : 'err');
        } elseif ($a === 'cron_regen') {
            cfg_set('cron_key', bin2hex(random_bytes(20))); flash(t('Neuer Cron-Link erzeugt – Cronjob anpassen.'), 'warn');
        }
        redirect('settings', ['tab' => $tab]);
    }
    $locations = db_all('SELECT * FROM locations ORDER BY is_default DESC, name');
    view('settings', ['tab' => $tab, 'locations' => $locations], t('Einstellungen'), t('Portal, Orte, E-Mail über Microsoft 365, Flyer und Updates'));

/* ================= Ersteinrichtung ================= */
case 'setup':
    if (setting('setup_done') || db_val('SELECT COUNT(*) FROM users')) { redirect('login'); }
    $error = '';
    if ($post) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = t('Bitte eine gültige E-Mail eingeben.'); }
        elseif ($err = pw_problem($pw, (string) ($_POST['password2'] ?? ''))) { $error = $err; }
        else {
            cfg_set('base_url', base_url());
            cfg_set('cron_key', bin2hex(random_bytes(20)));
            if (trim((string) ($_POST['app_name'] ?? '')) !== '') { cfg_set('app_name', trim((string) $_POST['app_name'])); }
            $uid = db_insert('users', ['email' => $email, 'name' => trim((string) ($_POST['name'] ?? '')) ?: 'Admin', 'role' => 'superadmin', 'active' => 1, 'lang' => lang(),
                'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'notes' => '', 'created_at' => now()]);
            setting_set('setup_done', now());
            login_as(db_one('SELECT * FROM users WHERE id = ?', [$uid]));
            flash(t('Einrichtung abgeschlossen. Richte jetzt noch die E-Mail ein, damit Einladungen verschickt werden.'));
            redirect('settings', ['tab' => 'email']);
        }
    }
    bare('setup', compact('error'));

/* ================= Cron ================= */
case 'cron':
    $ck = (string) cfg('cron_key');
    if (strlen($ck) < 16 || !hash_equals($ck, (string) ($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }
    header('Content-Type: application/json');
    echo json_encode(['update' => update_cron()]); exit;

default:
    http_response_code(404);
    view('notfound', [], t('Seite nicht gefunden'));
}
