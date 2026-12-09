<?php
declare(strict_types=1);

/**
 * Kleiner PDF-Generator ohne externe Bibliotheken (A4, Helvetica, JPEG-Bilder).
 * Erzeugt den Flyer und den Team-Plan eines Events.
 */
class MiniPdf {
    public float $w = 595.28, $h = 841.89;
    private array $pages = [];
    private string $cur = '';
    private array $images = [];
    private const HW = [32=>278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];

    public function addPage(): void { if ($this->cur !== '') { $this->pages[] = $this->cur; } $this->cur = ' '; }

    private static function enc(string $s): string {
        $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        if ($c === false) { $c = mb_convert_encoding($s, 'Windows-1252', 'UTF-8'); }
        return strtr($c, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
    public function width(string $s, float $size, bool $bold = false): float {
        $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) ?: $s; $w = 0;
        for ($i = 0, $n = strlen($c); $i < $n; $i++) { $w += self::HW[ord($c[$i])] ?? 556; }
        return $w * $size / 1000 * ($bold ? 1.06 : 1);
    }
    private static function rgb(array $c): string { return sprintf('%.3F %.3F %.3F', $c[0] / 255, $c[1] / 255, $c[2] / 255); }

    /** y = Abstand von oben (wie im Layout gewohnt). align: L|R|C */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, array $color = [12, 23, 47], string $align = 'L'): void {
        if ($align !== 'L') { $tw = $this->width($s, $size, $bold); $x -= $align === 'R' ? $tw : $tw / 2; }
        $this->cur .= sprintf("BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, self::rgb($color), $x, $this->h - $y, self::enc($s));
    }
    /** Mehrzeiliger Text mit Umbruch; gibt neue y-Position zurueck. */
    public function para(float $x, float $y, float $maxW, string $s, float $size = 10, bool $bold = false, array $color = [51, 51, 51], float $lh = 1.4): float {
        foreach (preg_split('/\n/', $s) as $line) {
            $buf = '';
            foreach (preg_split('/\s+/', trim($line)) as $word) {
                $try = $buf === '' ? $word : "$buf $word";
                if ($this->width($try, $size, $bold) > $maxW && $buf !== '') { $this->text($x, $y, $buf, $size, $bold, $color); $y += $size * $lh; $buf = $word; }
                else { $buf = $try; }
            }
            $this->text($x, $y, $buf, $size, $bold, $color); $y += $size * $lh;
        }
        return $y;
    }
    public function rect(float $x, float $y, float $w, float $h, array $fill): void {
        $this->cur .= sprintf("%s rg %.2F %.2F %.2F %.2F re f\n", self::rgb($fill), $x, $this->h - $y - $h, $w, $h);
    }
    public function box(float $x, float $y, float $w, float $h, array $color = [12, 23, 47], float $lw = 0.8): void {
        $this->cur .= sprintf("%s RG %.2F w %.2F %.2F %.2F %.2F re S\n", self::rgb($color), $lw, $x, $this->h - $y - $h, $w, $h);
    }
    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [210, 214, 222], float $lw = 0.6): void {
        $this->cur .= sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S\n", self::rgb($color), $lw, $x1, $this->h - $y1, $x2, $this->h - $y2);
    }
    /** JPEG einfuegen; Seitenverhaeltnis bleibt erhalten innerhalb maxW x maxH. */
    public function jpeg(string $file, float $x, float $y, float $maxW, float $maxH): array {
        $info = @getimagesize($file);
        if (!$info || $info[2] !== IMAGETYPE_JPEG) { return [0, 0]; }
        $key = md5_file($file);
        if (!isset($this->images[$key])) {
            $this->images[$key] = ['n' => count($this->images) + 1, 'w' => $info[0], 'h' => $info[1], 'data' => file_get_contents($file), 'cs' => ($info['channels'] ?? 3) === 1 ? 'DeviceGray' : (($info['channels'] ?? 3) === 4 ? 'DeviceCMYK' : 'DeviceRGB')];
        }
        $im = $this->images[$key];
        $s = min($maxW / $im['w'], $maxH / $im['h']);
        $w = $im['w'] * $s; $h = $im['h'] * $s;
        $this->cur .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /I%d Do Q\n", $w, $h, $x, $this->h - $y - $h, $im['n']);
        return [$w, $h];
    }

    public function output(): string {
        if ($this->cur !== '') { $this->pages[] = $this->cur; $this->cur = ''; }
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $n = 5; $xo = '';
        foreach ($this->images as $im) {
            $objs[$n] = "<< /Type /XObject /Subtype /Image /Width {$im['w']} /Height {$im['h']} /ColorSpace /{$im['cs']} /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($im['data']) . " >>\nstream\n" . $im['data'] . "\nendstream";
            $xo .= "/I{$im['n']} $n 0 R "; $n++;
        }
        $res = "<< /Font << /F1 3 0 R /F2 4 0 R >> /XObject << $xo>> >>";
        $kids = [];
        foreach ($this->pages as $content) {
            $z = gzcompress($content);
            $objs[$n] = '<< /Length ' . strlen($z) . " /Filter /FlateDecode >>\nstream\n" . $z . "\nendstream"; $c = $n++;
            $objs[$n] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources %s /Contents %d 0 R >>', $this->w, $this->h, $res, $c);
            $kids[] = "$n 0 R"; $n++;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n"; $off = [];
        foreach ($objs as $i => $o) { $off[$i] = strlen($pdf); $pdf .= "$i 0 obj\n$o\nendobj\n"; }
        $x = strlen($pdf); $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) { $pdf .= sprintf("%010d 00000 n \n", $off[$i] ?? 0); }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
        return $pdf;
    }
}

/* ---------------- Event-PDFs ---------------- */

function logo_file(): string { return is_file(DATA_DIR . '/logo.jpg') ? DATA_DIR . '/logo.jpg' : APP_DIR . '/default-logo.jpg'; }
function event_image_file(array $ev): ?string {
    $f = $ev['image'] ? DATA_DIR . '/uploads/' . basename((string) $ev['image']) : '';
    return $f && is_file($f) ? $f : null;
}
/**
 * Tage eines Events (JJJJ-MM-TT). Endet ein Event am Folgetag vor 06:00 (z. B. 18:00–02:00),
 * zaehlt das nicht als eigener Tag.
 */
function event_days(array $ev): array {
    if (empty($ev['start_at'])) { return []; }
    $d = substr((string) $ev['start_at'], 0, 10);
    $last = $ev['end_at'] ? substr((string) $ev['end_at'], 0, 10) : $d;
    if ($last > $d && substr((string) $ev['end_at'], 11, 5) <= '06:00') { $last = date('Y-m-d', strtotime($last . ' -1 day')); }
    $days = [];
    for ($t = strtotime($d); $t <= strtotime($last) && count($days) < 31; $t = strtotime('+1 day', $t)) { $days[] = date('Y-m-d', $t); }
    return $days ?: [$d];
}
function is_multiday(array $ev): bool { return count(event_days($ev)) > 1; }
function day_label(string $date, bool $long = true): string {
    $t = strtotime($date);
    return wd_name((int) date('w', $t), $long) . ($long ? ', ' : ' ') . date($long ? 'd.m.Y' : 'd.m.', $t);
}

function ev_when(array $ev): string {
    if (!$ev['start_at']) { return t('Datum folgt'); }
    $days = event_days($ev);
    $t = date('H:i', strtotime($ev['start_at']));
    if (count($days) > 1) {
        $first = strtotime($days[0]); $lastD = strtotime(end($days));
        return wd_name((int) date('w', $first)) . ', ' . date('d.m.', $first) . ' – ' . wd_name((int) date('w', $lastD)) . ', ' . date('d.m.Y', $lastD) . ' · ' . t('%d Tage', count($days));
    }
    $d = day_label($days[0]);
    if ($t !== '00:00') { $d .= ' · ' . with_oclock($t . ($ev['end_at'] ? ' – ' . date('H:i', strtotime($ev['end_at'])) : '')); }
    return $d;
}

/** Link, ueber den sich Leute fuer dieses Event melden (fuer QR-Code und Einladungstext) */
function event_link(int $id): string {
    $k = event_join_key($id);
    return abs_url('info', ['id' => $id] + ($k !== '' && self_register_on() ? ['k' => $k] : []));
}
/** Schluessel im QR-Code/Link eines Events (wird bei Bedarf angelegt) */
function event_join_key(int $id, bool $renew = false): string {
    $k = (string) db_val('SELECT join_key FROM events WHERE id = ?', [$id]);
    if ($k === '' || $renew) { $k = bin2hex(random_bytes(8)); db_exec('UPDATE events SET join_key = ? WHERE id = ?', [$k, $id]); }
    return $k;
}
function event_key_ok(array $ev, string $k): bool { return $k !== '' && (string) ($ev['join_key'] ?? '') !== '' && hash_equals((string) $ev['join_key'], $k); }
function self_register_on(): bool { return (bool) cfg('self_register', true); }

/** Flyer A4: Logo/Bild, alle Infos, Schichten mit freien Plaetzen, QR-Code zur Anmeldung */
function flyer_pdf(int $eventId): string {
    $ev = db_one('SELECT * FROM events WHERE id = ?', [$eventId]);
    $shifts = db_all("SELECT s.*, (SELECT COUNT(*) FROM assignments a WHERE a.shift_id = s.id AND a.status = 'approved') AS approved FROM shifts s WHERE s.event_id = ? AND s.released = 1 ORDER BY s.start_at, s.position", [$eventId]);
    $fl = (array) cfg('flyer', []);
    $Y = [255, 198, 26]; $R = [227, 23, 43]; $W = [255, 255, 255]; $G = [200, 200, 205];
    $pdf = new MiniPdf(); $pdf->addPage();
    $pw = $pdf->w; $ph = $pdf->h; $mx = 42;
    $pdf->rect(0, 0, $pw, $ph, [11, 11, 13]);

    $img = event_image_file($ev);
    $src = $img ?: logo_file(); $info = @getimagesize($src); $ih = 0;
    if ($info) {
        $sc = min(($pw - 2 * $mx) / $info[0], ($img ? 300 : 290) / $info[1]); $iw = $info[0] * $sc; $ih = $info[1] * $sc;
        $pdf->jpeg($src, ($pw - $iw) / 2, 30, $iw, $ih);
    }
    $y = 30 + $ih + 34;

    $title = mb_strtoupper((string) $ev['title']);
    $size = 34; while ($size > 18 && $pdf->width($title, $size, true) > $pw - 2 * $mx) { $size -= 2; }
    $y = $pdf->para($mx, $y, $pw - 2 * $mx, $title, $size, true, $Y, 1.1) + 4;
    $pdf->text($mx, $y, ev_when($ev), 14, true, $W); $y += 19;
    $place = trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', ');
    if ($place !== '') { $y = $pdf->para($mx, $y, $pw - 2 * $mx, $place, 12, false, $G, 1.35); }
    $y += 6; $pdf->rect($mx, $y, 120, 3, $R); $y += 24;

    $qrW = 128; $colW = $pw - 2 * $mx - $qrW - 24;
    $top = $y;
    if ($shifts) {
        $pdf->text($mx, $y, (string) ($fl['headline'] ?? '') !== '' ? (string) $fl['headline'] : t('WIR SUCHEN DICH!'), 17, true, $R); $y += 22;
        $multi = is_multiday($ev); $off = $multi ? 128 : 78;
        foreach (array_slice($shifts, 0, $multi ? 12 : 10) as $s) {
            $free = max(0, (int) $s['needed'] - (int) $s['approved']);
            $pdf->text($mx, $y, ($multi ? day_label(substr($s['start_at'], 0, 10), false) . '  ' : '') . date('H:i', strtotime($s['start_at'])) . '–' . date('H:i', strtotime($s['end_at'])), 11, true, $Y);
            $pdf->text($mx + $off, $y, mb_strimwidth((string) $s['position'], 0, $multi ? 26 : 34, '…') . '  ·  ' . ($free ? t('noch %d frei', $free) : t('voll')), 11, false, $W);
            $y += 16;
        }
        $y += 6;
    }
    $infos = array_filter([
        $ev['meet_point'] ? t('Treffpunkt') . ': ' . $ev['meet_point'] : '',
        $ev['dresscode'] ? t('Dresscode / Mitbringen') . ': ' . $ev['dresscode'] : '',
        trim((string) $ev['info']),
    ]);
    $maxY = $ph - 70;
    foreach ($infos as $t) {
        if ($y > $maxY - 14) { break; }
        $lines = mb_substr($t, 0, 700);
        $y = $pdf->para($mx, $y, $colW, $lines, 10.5, false, $G, 1.4) + 4;
    }

    // QR-Code rechts
    $m = qr_matrix(event_link($eventId));
    if ($m) {
        $n = count($m); $cell = ($qrW - 12) / $n; $qx = $pw - $mx - $qrW; $qy = $top;
        $pdf->rect($qx, $qy, $qrW, $qrW, $W);
        foreach ($m as $ry => $row) { foreach ($row as $rx => $on) { if ($on) { $pdf->rect($qx + 6 + $rx * $cell, $qy + 6 + $ry * $cell, $cell + 0.05, $cell + 0.05, [0, 0, 0]); } } }
        $pdf->text($qx + $qrW / 2, $qy + $qrW + 18, t('Scannen & melden'), 12, true, $Y, 'C');
        $pdf->text($qx + $qrW / 2, $qy + $qrW + 32, t('Login im Team-Portal'), 8.5, false, $G, 'C');
    }

    // Fusszeile
    $pdf->rect(0, $ph - 44, $pw, 44, $R);
    $contact = trim(($ev['contact_name'] ?: ($fl['contact'] ?? '')) . ' ' . ($ev['contact_phone'] ?: ($fl['phone'] ?? '')));
    $foot = mb_strtoupper((string) ($fl['footer'] ?? '') ?: 'EVENTCREW-FAMILY') . ($contact !== '' ? '   ·   ' . t('Kontakt') . ': ' . $contact : '');
    $pdf->text($pw / 2, $ph - 18, $foot, 11.5, true, $W, 'C');
    return $pdf->output();
}

/** Team-Plan: pro Schicht alle bestaetigten Leute mit Handy, offene Anfragen markiert, freie Plaetze als Leerzeilen */
function plan_pdf(int $eventId): string {
    $ev = db_one('SELECT * FROM events WHERE id = ?', [$eventId]);
    $shifts = db_all('SELECT * FROM shifts WHERE event_id = ? ORDER BY start_at, position', [$eventId]);
    $people = [];
    foreach (db_all("SELECT a.*, u.name, u.phone, u.email FROM assignments a JOIN users u ON u.id = a.user_id JOIN shifts s ON s.id = a.shift_id
            WHERE s.event_id = ? AND a.status IN ('approved','pending') ORDER BY CASE a.status WHEN 'approved' THEN 0 ELSE 1 END, u.name", [$eventId]) as $r) { $people[$r['shift_id']][] = $r; }
    $K = [11, 11, 13]; $Y = [255, 198, 26]; $R = [227, 23, 43]; $T = [30, 30, 34]; $M = [110, 112, 120]; $L = [215, 217, 222];
    $pdf = new MiniPdf(); $pw = $pdf->w; $ph = $pdf->h; $mx = 36;
    $page = 0; $y = 0;
    $head = function () use ($pdf, $ev, $pw, $mx, $K, $Y, $R, &$page, &$y) {
        $pdf->addPage(); $page++;
        $pdf->rect(0, 0, $pw, 84, $K); $pdf->rect(0, 84, $pw, 4, $R);
        $pdf->jpeg(logo_file(), $mx, 8, 50, 68);
        $pdf->text($mx + 64, 34, t('Team-Plan') . ': ' . mb_strimwidth((string) $ev['title'], 0, 60, '…'), 18, true, $Y);
        $pdf->text($mx + 64, 54, ev_when($ev), 10.5, false, [255, 255, 255]);
        $pdf->text($mx + 64, 69, mb_strimwidth(trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', '), 0, 95, '…'), 10, false, [200, 200, 205]);
        $y = 112;
    };
    $head();
    $meta = array_filter([
        $ev['meet_point'] ? t('Treffpunkt') . ': ' . $ev['meet_point'] : '',
        $ev['dresscode'] ? t('Dresscode / Mitbringen') . ': ' . $ev['dresscode'] : '',
        ($ev['contact_name'] || $ev['contact_phone']) ? t('Event-Manager') . ': ' . trim($ev['contact_name'] . ' · ' . $ev['contact_phone'], ' ·') : '',
    ]);
    foreach ($meta as $t) { $y = $pdf->para($mx, $y, $pw - 2 * $mx, $t, 10, false, $T, 1.35); }
    if ($meta) { $y += 8; }
    $cols = [[$mx, '#'], [$mx + 24, t('Name')], [$mx + 214, t('Handy')], [$mx + 324, t('Status')], [$mx + 394, t('Bemerkung')]];
    $total = 0; $filled = 0;
    if (!$shifts) { $pdf->text($mx, $y + 10, t('Für dieses Event sind noch keine Schichten angelegt.'), 11, false, $M); }
    foreach ($shifts as $s) {
        $list = $people[$s['id']] ?? [];
        $conf = count(array_filter($list, fn($r) => $r['status'] === 'approved'));
        $rows = max((int) $s['needed'], count($list));
        $total += (int) $s['needed']; $filled += $conf;
        if ($y + 40 + min($rows, 3) * 18 > $ph - 50) { $head(); }
        $pdf->rect($mx, $y, $pw - 2 * $mx, 22, $Y);
        $pdf->text($mx + 8, $y + 15, mb_strimwidth((string) $s['position'], 0, 40, '…'), 11.5, true, $K);
        $pdf->text($mx + 250, $y + 15, day_label(substr($s['start_at'], 0, 10), false) . '  ' . with_oclock(date('H:i', strtotime($s['start_at'])) . '–' . date('H:i', strtotime($s['end_at']))), 10.5, true, $K);
        $pdf->text($pw - $mx - 8, $y + 15, $conf . '/' . (int) $s['needed'] . ' ' . t('bestätigt'), 10, true, $K, 'R');
        $y += 22;
        if ($s['notes']) { $pdf->rect($mx, $y, $pw - 2 * $mx, 16, [255, 246, 214]); $pdf->text($mx + 8, $y + 11, t('Hinweis') . ': ' . mb_strimwidth((string) $s['notes'], 0, 110, '…'), 8.5, false, $T); $y += 16; }
        foreach ($cols as [$cx, $cl]) { $pdf->text($cx + 4, $y + 12, $cl, 8, true, $M); }
        $y += 16;
        for ($i = 0; $i < $rows; $i++) {
            if ($y > $ph - 50) { $head(); }
            $r = $list[$i] ?? null;
            $pdf->text($mx + 4, $y + 12, (string) ($i + 1), 9.5, false, $M);
            if ($r) {
                $pdf->text($mx + 28, $y + 12, mb_strimwidth((string) $r['name'], 0, 32, '…'), 10, true, $T);
                $pdf->text($mx + 218, $y + 12, mb_strimwidth((string) $r['phone'], 0, 18, '…'), 9.5, false, $T);
                $pdf->text($mx + 328, $y + 12, $r['status'] === 'approved' ? t('bestätigt') : t('angefragt'), 9, $r['status'] !== 'approved', $r['status'] === 'approved' ? [31, 157, 107] : [183, 121, 31]);
                $pdf->text($mx + 398, $y + 12, mb_strimwidth((string) $r['note'], 0, 30, '…'), 8.5, false, $M);
            } else {
                $pdf->text($mx + 28, $y + 12, '— ' . t('offen') . ' —', 9.5, false, $R);
            }
            $pdf->line($mx, $y + 18, $pw - $mx, $y + 18, $L);
            $y += 18;
        }
        $y += 14;
    }
    if ($shifts) {
        if ($y > $ph - 70) { $head(); }
        $pdf->text($mx, $y + 6, t('Gesamt: %1$d von %2$d Plätzen bestätigt', $filled, $total), 11, true, $T);
    }
    // Seitenzahlen gehen mit MiniPdf nicht rueckwirkend; Datum der Erstellung genuegt
    $pdf->text($mx, $ph - 22, cfg('app_name') . ' · ' . t('erstellt am %s', date('d.m.Y H:i')), 8, false, $M);
    return $pdf->output();
}
