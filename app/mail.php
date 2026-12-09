<?php
declare(strict_types=1);

/**
 * E-Mail-Versand ueber Microsoft Graph (App-Registrierung, Client Credentials)
 * im Namen einer Shared Mailbox. Fehler werden protokolliert und blockieren nie das Portal.
 */

function graph_cfg(): array { return (array) cfg('graph', []); }
function mail_enabled(): bool {
    $g = graph_cfg();
    return !empty($g['enabled']) && (!empty($g['mock']) || (!empty($g['tenant_id']) && !empty($g['client_id']) && !empty($g['client_secret']) && !empty($g['sender'])));
}

function mail_log(string $msg): void {
    @file_put_contents(DATA_DIR . '/mail.log', date('Y-m-d H:i:s') . ' ' . $msg . PHP_EOL, FILE_APPEND);
}

function graph_token(): ?string {
    $g = graph_cfg();
    $cached = json_decode((string) setting('graph_token', ''), true);
    if (is_array($cached) && ($cached['exp'] ?? 0) > time() + 60) { return $cached['t']; }
    $ch = curl_init('https://login.microsoftonline.com/' . rawurlencode($g['tenant_id']) . '/oauth2/v2.0/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'client_credentials', 'client_id' => $g['client_id'], 'client_secret' => $g['client_secret'],
            'scope' => 'https://graph.microsoft.com/.default',
        ]),
    ]);
    $res = json_decode((string) curl_exec($ch), true);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || empty($res['access_token'])) {
        mail_log('TOKEN-FEHLER ' . $code . ' ' . ($res['error_description'] ?? $res['error'] ?? 'keine Antwort'));
        setting_set('mail_last_error', date('d.m.Y H:i') . ' – Anmeldung bei Microsoft fehlgeschlagen: ' . mb_substr((string) ($res['error_description'] ?? $res['error'] ?? 'HTTP ' . $code), 0, 200));
        return null;
    }
    setting_set('graph_token', json_encode(['t' => $res['access_token'], 'exp' => time() + (int) ($res['expires_in'] ?? 3600)]));
    return $res['access_token'];
}

/**
 * Sendet eine Mail. $to/$cc/$bcc: Liste von E-Mail-Adressen.
 * $attachments: [['name' => 'x.pdf', 'type' => 'application/pdf', 'data' => binary]]
 */
function send_mail(array $to, string $subject, string $html, array $attachments = [], array $cc = [], array $bcc = []): bool {
    if (!mail_enabled()) { return false; }
    $clean = fn(array $l) => array_values(array_unique(array_filter(array_map(fn($a) => strtolower(trim((string) $a)), $l), fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL))));
    $to = $clean($to); $cc = $clean($cc); $bcc = $clean($bcc);
    if (!$to && !$bcc) { return false; }
    $g = graph_cfg();
    $rcp = fn(array $l) => array_map(fn($a) => ['emailAddress' => ['address' => $a]], $l);
    $msg = [
        'subject' => $subject,
        'body'    => ['contentType' => 'HTML', 'content' => $html],
        'toRecipients' => $rcp($to ?: [$g['sender'] ?? '']),
    ];
    if ($cc) { $msg['ccRecipients'] = $rcp($cc); }
    if ($bcc) { $msg['bccRecipients'] = $rcp($bcc); }
    if (!empty($g['reply_to'])) { $msg['replyTo'] = $rcp([$g['reply_to']]); }
    foreach ($attachments as $a) {
        $msg['attachments'][] = ['@odata.type' => '#microsoft.graph.fileAttachment', 'name' => $a['name'], 'contentType' => $a['type'], 'contentBytes' => base64_encode($a['data'])];
    }

    if (!empty($g['mock'])) {   // lokale Tests: Mail als Datei ablegen
        @mkdir(DATA_DIR . '/mail-outbox', 0770, true);
        $f = DATA_DIR . '/mail-outbox/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        file_put_contents($f . '.html', "<!-- TO: " . implode(',', $to) . " CC: " . implode(',', $cc) . " BCC: " . implode(',', $bcc) . " SUBJECT: $subject -->\n" . $html);
        foreach ($attachments as $a) { file_put_contents($f . '-' . $a['name'], $a['data']); }
        mail_log('MOCK an ' . implode(',', array_merge($to, $bcc)) . ': ' . $subject);
        return true;
    }

    $token = graph_token();
    if (!$token) { return false; }
    $ch = curl_init('https://graph.microsoft.com/v1.0/users/' . rawurlencode($g['sender']) . '/sendMail');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['message' => $msg, 'saveToSentItems' => (bool) ($g['save_to_sent'] ?? true)]),
    ]);
    $body = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 202) {
        mail_log('OK an ' . implode(',', array_merge($to, $bcc)) . ': ' . $subject);
        return true;
    }
    if ($code === 401) { setting_set('graph_token', ''); }
    $err = json_decode($body, true)['error']['message'] ?? ('HTTP ' . $code);
    mail_log('FEHLER ' . $code . ' an ' . implode(',', $to) . ': ' . $err);
    setting_set('mail_last_error', date('d.m.Y H:i') . ' – ' . mb_substr((string) $err, 0, 200));
    return false;
}

/** HTML-Mail im EventCrew-Design (Schwarz, Gelb, Rot) */
function mail_html(string $heading, string $bodyHtml, ?string $btnText = null, ?string $btnUrl = null): string {
    $logo = e(base_url() . '/assets/logo-mail.jpg');
    $btn = $btnText && $btnUrl ? '<p style="margin:26px 0 6px"><a href="' . e($btnUrl) . '" style="background:#FFC61A;color:#000;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:8px;display:inline-block">' . e($btnText) . '</a></p>'
        . '<p style="font-size:12px;color:#6E7687;word-break:break-all">Falls der Knopf nicht geht, diesen Link öffnen:<br>' . e($btnUrl) . '</p>' : '';
    return '<!doctype html><html><body style="margin:0;background:#F2F2F4;font-family:Segoe UI,Arial,sans-serif;color:#1b1b1f">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F2F2F4;padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:12px;overflow:hidden">
<tr><td style="background:#000;padding:14px 28px;border-bottom:4px solid #E3172B"><img src="' . $logo . '" alt="EventCrew-Family" height="64" style="display:block;border-radius:50%"></td></tr>
<tr><td style="padding:28px">
<h1 style="margin:0 0 14px;font-size:22px;color:#000">' . e($heading) . '</h1>
<div style="font-size:15px;line-height:1.55">' . $bodyHtml . '</div>' . $btn . '
</td></tr>
<tr><td style="padding:16px 28px;background:#F2F2F4;color:#6E7687;font-size:12px">' . e(cfg('app_name')) . ' · Diese E-Mail wurde automatisch versendet.</td></tr>
</table></td></tr></table></body></html>';
}

function abs_url(string $p, array $q = []): string { return base_url() . '/' . url($p, $q); }

function shift_line(array $s): string {
    return '<b>' . e($s['event_title'] ?? '') . '</b><br>' . e($s['position']) . ' · ' . fdate($s['start_at'], false) . ', ' . ftime($s['start_at']) . '–' . ftime($s['end_at']);
}

/* ---------------- Benachrichtigungen ---------------- */

/** Info an Admins: neue Meldung eines Mitarbeiters */
function notify_new_application(int $assignmentId): void {
    $a = db_one('SELECT a.*, u.name, s.position, s.start_at, s.end_at, s.event_id, e.title AS event_title FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id WHERE a.id = ?', [$assignmentId]);
    if (!$a) { return; }
    $to = (array) (graph_cfg()['admin_notify'] ?? []);
    if (!$to) { $to = array_column(db_all("SELECT email FROM users WHERE role = 'admin' AND active = 1"), 'email'); }
    $html = mail_html('Neue Meldung: ' . $a['name'], '<p>' . e($a['name']) . ' möchte arbeiten:</p><p>' . shift_line($a) . '</p>' . ($a['note'] ? '<p>Nachricht: „' . e($a['note']) . '“</p>' : ''), 'Jetzt freigeben', abs_url('event', ['id' => $a['event_id']]));
    send_mail($to, 'Neue Meldung: ' . $a['name'] . ' – ' . $a['event_title'], $html);
}

/** Info an Mitarbeiter: bestaetigt / abgelehnt / eingeteilt / entfernt */
function notify_assignment_status(int $assignmentId, string $what): void {
    $a = db_one('SELECT a.*, u.name, u.email, s.position, s.start_at, s.end_at, s.notes, s.event_id, e.title AS event_title, e.location, e.meet_point FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id JOIN events e ON e.id = s.event_id WHERE a.id = ?', [$assignmentId]);
    if (!$a) { return; }
    $first = e(explode(' ', $a['name'])[0]);
    $line = '<p>' . shift_line($a) . ($a['location'] ? '<br>' . e($a['location']) : '') . ($a['meet_point'] ? '<br>Treffpunkt: ' . e($a['meet_point']) : '') . '</p>' . ($a['notes'] ? '<p>ℹ️ ' . e($a['notes']) . '</p>' : '');
    $m = [
        'approved' => ['Du bist eingeplant ✔', "Hallo $first, deine Meldung wurde bestätigt:" ],
        'assigned' => ['Du wurdest eingeteilt', "Hallo $first, du wurdest für folgenden Einsatz eingeteilt:"],
        'rejected' => ['Meldung leider abgelehnt', "Hallo $first, für diesen Einsatz konnten wir dich diesmal leider nicht einplanen:"],
        'removed'  => ['Einsatz abgesagt', "Hallo $first, du wurdest aus folgendem Einsatz genommen:"],
    ][$what] ?? null;
    if (!$m) { return; }
    send_mail([$a['email']], $m[0] . ' – ' . $a['event_title'], mail_html($m[0], '<p>' . $m[1] . '</p>' . $line, 'Alle Infos zum Event', abs_url('info', ['id' => $a['event_id']])));
}

/** Info an alle aktiven Mitarbeiter: neue freigegebene Schichten fuer ein Event (max. 1x pro 15 Min. pro Event) */
function notify_shifts_released(int $eventId): void {
    $key = 'notify_ev_' . $eventId;
    if ((int) setting($key, '0') > time() - 900) { return; }
    $shifts = db_all("SELECT s.*, e.title AS event_title, (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'approved') AS approved
        FROM shifts s JOIN events e ON e.id = s.event_id WHERE s.event_id = ? AND s.released = 1 AND s.start_at >= ? ORDER BY s.start_at", [$eventId, date('Y-m-d H:i')]);
    $shifts = array_filter($shifts, fn($s) => $s['approved'] < $s['needed']);
    if (!$shifts) { return; }
    $staff = array_column(db_all("SELECT email FROM users WHERE active = 1 AND role = 'staff'"), 'email');
    if (!$staff) { return; }
    $title = reset($shifts)['event_title'];
    $list = '';
    foreach ($shifts as $s) { $list .= '<li style="margin-bottom:8px">' . e($s['position']) . ' · ' . fdate($s['start_at'], false) . ', ' . ftime($s['start_at']) . '–' . ftime($s['end_at']) . ' (' . ($s['needed'] - $s['approved']) . ' frei)</li>'; }
    $html = mail_html('Neue Einsätze: ' . $title, '<p>Für <b>' . e($title) . '</b> suchen wir Leute:</p><ul style="padding-left:18px">' . $list . '</ul><p>Die Plätze sind begrenzt – melde dich direkt im Portal.</p>', 'Jetzt melden', abs_url('info', ['id' => $eventId]));
    // Ein Versand mit allen Mitarbeitern in BCC (Adressen bleiben privat)
    if (send_mail([], 'Neue Einsätze: ' . $title, $html, [], [], $staff)) { setting_set($key, (string) time()); }
}
