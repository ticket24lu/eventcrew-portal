<?php
declare(strict_types=1);

/**
 * Kleiner QR-Code-Generator ohne Bibliotheken (Byte-Modus, Fehlerkorrektur M, Version 1–10).
 * Reicht fuer Links bis ca. 210 Zeichen. qr_matrix() gibt Zeilen mit true = dunkel zurueck.
 */

const QR_M = [   // Version => [EC-Codewoerter pro Block, [[Anzahl Bloecke, Datenwoerter], ...]]
    1 => [10, [[1, 16]]], 2 => [16, [[1, 28]]], 3 => [26, [[1, 44]]], 4 => [18, [[2, 32]]], 5 => [24, [[2, 43]]],
    6 => [16, [[4, 27]]], 7 => [18, [[4, 31]]], 8 => [22, [[2, 38], [2, 39]]], 9 => [22, [[3, 36], [2, 37]]], 10 => [26, [[4, 43], [1, 44]]],
];
const QR_ALIGN = [1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34], 7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50]];

function qr_gf_mul(int $x, int $y): int {
    $z = 0;
    for ($i = 7; $i >= 0; $i--) { $z = ($z << 1) ^ (($z >> 7) * 0x11D); $z ^= (($y >> $i) & 1) * $x; }
    return $z & 0xFF;
}
function qr_rs(array $data, int $degree): array {
    $div = array_fill(0, $degree, 0); $div[$degree - 1] = 1; $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        for ($j = 0; $j < $degree; $j++) { $div[$j] = qr_gf_mul($div[$j], $root); if ($j + 1 < $degree) { $div[$j] ^= $div[$j + 1]; } }
        $root = qr_gf_mul($root, 0x02);
    }
    $res = array_fill(0, $degree, 0);
    foreach ($data as $b) {
        $f = $b ^ array_shift($res); $res[] = 0;
        for ($i = 0; $i < $degree; $i++) { $res[$i] ^= qr_gf_mul($div[$i], $f); }
    }
    return $res;
}

function qr_matrix(string $text): ?array {
    $bytes = array_values(unpack('C*', $text) ?: []);
    $ver = 0;
    foreach (QR_M as $v => [$ec, $groups]) {
        $cap = 0; foreach ($groups as [$n, $d]) { $cap += $n * $d; }
        if (4 + ($v < 10 ? 8 : 16) + 8 * count($bytes) <= $cap * 8) { $ver = $v; break; }
    }
    if (!$ver) { return null; }
    [$ecLen, $groups] = QR_M[$ver];
    $capBytes = 0; foreach ($groups as [$n, $d]) { $capBytes += $n * $d; }

    // Bitstrom
    $bits = '0100' . str_pad(decbin(count($bytes)), $ver < 10 ? 8 : 16, '0', STR_PAD_LEFT);
    foreach ($bytes as $b) { $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT); }
    $bits .= str_repeat('0', min(4, $capBytes * 8 - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $data = array_map('bindec', str_split($bits, 8));
    for ($pad = 0xEC; count($data) < $capBytes; $pad ^= 0xEC ^ 0x11) { $data[] = $pad; }

    // Bloecke + Fehlerkorrektur, verschraenkt
    $blocks = []; $ecs = []; $pos = 0;
    foreach ($groups as [$n, $d]) { for ($i = 0; $i < $n; $i++) { $blk = array_slice($data, $pos, $d); $pos += $d; $blocks[] = $blk; $ecs[] = qr_rs($blk, $ecLen); } }
    $final = [];
    $maxD = max(array_map('count', $blocks));
    for ($i = 0; $i < $maxD; $i++) { foreach ($blocks as $blk) { if (isset($blk[$i])) { $final[] = $blk[$i]; } } }
    for ($i = 0; $i < $ecLen; $i++) { foreach ($ecs as $e) { $final[] = $e[$i]; } }

    $size = $ver * 4 + 17;
    $m = array_fill(0, $size, array_fill(0, $size, false));
    $fn = array_fill(0, $size, array_fill(0, $size, false));
    $set = function (int $x, int $y, bool $dark) use (&$m, &$fn) { $m[$y][$x] = $dark; $fn[$y][$x] = true; };

    // Funktionsmuster
    for ($i = 0; $i < $size; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
        for ($dy = -4; $dy <= 4; $dy++) { for ($dx = -4; $dx <= 4; $dx++) {
            $x = $cx + $dx; $y = $cy + $dy;
            if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) { continue; }
            $d = max(abs($dx), abs($dy)); $set($x, $y, $d !== 2 && $d !== 4);
        } }
    }
    $al = QR_ALIGN[$ver]; $na = count($al);
    for ($i = 0; $i < $na; $i++) { for ($j = 0; $j < $na; $j++) {
        if (($i === 0 && $j === 0) || ($i === 0 && $j === $na - 1) || ($i === $na - 1 && $j === 0)) { continue; }
        for ($dy = -2; $dy <= 2; $dy++) { for ($dx = -2; $dx <= 2; $dx++) { $set($al[$i] + $dx, $al[$j] + $dy, max(abs($dx), abs($dy)) !== 1); } }
    } }
    $drawFormat = function (int $mask) use ($set, $size) {
        $d = (0 << 3) | $mask; $r = $d;   // Stufe M = 00
        for ($i = 0; $i < 10; $i++) { $r = ($r << 1) ^ (($r >> 9) * 0x537); }
        $b = (($d << 10) | $r) ^ 0x5412;
        $bit = fn(int $i) => (($b >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) { $set(8, $i, $bit($i)); }
        $set(8, 7, $bit(6)); $set(8, 8, $bit(7)); $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) { $set(14 - $i, 8, $bit($i)); }
        for ($i = 0; $i < 8; $i++) { $set($size - 1 - $i, 8, $bit($i)); }
        for ($i = 8; $i < 15; $i++) { $set(8, $size - 15 + $i, $bit($i)); }
        $set(8, $size - 8, true);
    };
    $drawFormat(0);
    if ($ver >= 7) {
        $r = $ver; for ($i = 0; $i < 12; $i++) { $r = ($r << 1) ^ (($r >> 11) * 0x1F25); }
        $b = ($ver << 12) | $r;
        for ($i = 0; $i < 18; $i++) { $bit = (($b >> $i) & 1) === 1; $a = $size - 11 + $i % 3; $c = intdiv($i, 3); $set($a, $c, $bit); $set($c, $a, $bit); }
    }

    // Daten im Zickzack
    $bitstr = ''; foreach ($final as $b) { $bitstr .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT); }
    $k = 0; $n = strlen($bitstr);
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) { $right = 5; }
        for ($vert = 0; $vert < $size; $vert++) {
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j; $up = (($right + 1) & 2) === 0; $y = $up ? $size - 1 - $vert : $vert;
                if (!$fn[$y][$x]) { $m[$y][$x] = $k < $n && $bitstr[$k] === '1'; $k++; }
            }
        }
    }

    // Beste Maske waehlen
    $best = null; $bestScore = PHP_INT_MAX;
    for ($mask = 0; $mask < 8; $mask++) {
        $t = $m;
        for ($y = 0; $y < $size; $y++) { for ($x = 0; $x < $size; $x++) {
            if ($fn[$y][$x]) { continue; }
            $inv = match ($mask) {
                0 => ($x + $y) % 2 === 0, 1 => $y % 2 === 0, 2 => $x % 3 === 0, 3 => ($x + $y) % 3 === 0,
                4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0, 5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0, 7 => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
            };
            if ($inv) { $t[$y][$x] = !$t[$y][$x]; }
        } }
        $m2 = $t; $fnc = $fn;
        // Formatinfo fuer diese Maske einsetzen
        $setT = function (int $x, int $y, bool $d) use (&$m2) { $m2[$y][$x] = $d; };
        $d = $mask; $r = $d; for ($i = 0; $i < 10; $i++) { $r = ($r << 1) ^ (($r >> 9) * 0x537); }
        $b = (($d << 10) | $r) ^ 0x5412; $bit = fn(int $i) => (($b >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) { $setT(8, $i, $bit($i)); }
        $setT(8, 7, $bit(6)); $setT(8, 8, $bit(7)); $setT(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) { $setT(14 - $i, 8, $bit($i)); }
        for ($i = 0; $i < 8; $i++) { $setT($size - 1 - $i, 8, $bit($i)); }
        for ($i = 8; $i < 15; $i++) { $setT(8, $size - 15 + $i, $bit($i)); }
        $setT(8, $size - 8, true);
        $score = qr_penalty($m2, $size);
        if ($score < $bestScore) { $bestScore = $score; $best = $m2; }
    }
    return $best;
}

function qr_penalty(array $m, int $size): int {
    $p = 0; $dark = 0;
    for ($y = 0; $y < $size; $y++) {
        foreach ([true, false] as $rows) {
            $run = 1;
            for ($i = 1; $i <= $size; $i++) {
                $same = $i < $size && ($rows ? $m[$y][$i] === $m[$y][$i - 1] : $m[$i][$y] === $m[$i - 1][$y]);
                if ($same) { $run++; } else { if ($run >= 5) { $p += $run - 2; } $run = 1; }
            }
        }
        for ($x = 0; $x < $size; $x++) {
            if ($m[$y][$x]) { $dark++; }
            if ($x < $size - 1 && $y < $size - 1 && $m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) { $p += 3; }
        }
    }
    $p += intdiv(abs($dark * 20 - $size * $size * 10), $size * $size) * 10;
    return $p;
}

/** QR-Code als SVG (fuer die Webseite) */
function qr_svg(string $text, int $px = 220): string {
    $m = qr_matrix($text);
    if (!$m) { return ''; }
    $n = count($m); $q = 4; $d = '';
    foreach ($m as $y => $row) { foreach ($row as $x => $on) { if ($on) { $d .= 'M' . ($x + $q) . ',' . ($y + $q) . 'h1v1h-1z'; } } }
    $s = $n + 2 * $q;
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $px . '" height="' . $px . '" viewBox="0 0 ' . $s . ' ' . $s . '" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="' . $d . '"/></svg>';
}
