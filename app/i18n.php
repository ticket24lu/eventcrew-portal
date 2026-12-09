<?php
declare(strict_types=1);

/**
 * Mehrsprachigkeit: Lëtzebuergesch (Standard), Deutsch, Français.
 * Texte stehen im Code auf Deutsch: t('Speichern'). Uebersetzungen in app/lang/lb.php und app/lang/fr.php
 * (Schluessel = deutscher Text). Fehlt eine Uebersetzung, erscheint der deutsche Text.
 * Platzhalter wie in sprintf: t('Einladung an %s gesendet.', $mail)
 */

const LANGS = ['lb' => 'Lëtzebuergesch', 'de' => 'Deutsch', 'fr' => 'Français'];
const LANG_SHORT = ['lb' => 'LB', 'de' => 'DE', 'fr' => 'FR'];

function default_lang(): string { $l = (string) cfg('default_lang', 'lb'); return isset(LANGS[$l]) ? $l : 'lb'; }

/** Aktuelle Sprache: Konto > Auswahl in dieser Sitzung/Cookie > Standard */
function lang(): string {
    if (!empty($GLOBALS['LANG_FORCE'])) { return $GLOBALS['LANG_FORCE']; }
    $u = function_exists('me') && PHP_SAPI !== 'cli' ? me() : null;
    if ($u && isset(LANGS[(string) ($u['lang'] ?? '')])) { return $u['lang']; }
    $s = (string) ($_SESSION['lang'] ?? ($_COOKIE['ec_lang'] ?? ''));
    return isset(LANGS[$s]) ? $s : default_lang();
}
function lang_of(?array $user): string { $l = (string) ($user['lang'] ?? ''); return isset(LANGS[$l]) ? $l : default_lang(); }

/** Fuehrt $fn in einer bestimmten Sprache aus (z. B. Mail an jemanden mit anderer Sprache). */
function with_lang(string $l, callable $fn) {
    $old = $GLOBALS['LANG_FORCE'] ?? null;
    $GLOBALS['LANG_FORCE'] = isset(LANGS[$l]) ? $l : default_lang();
    try { return $fn(); } finally { $GLOBALS['LANG_FORCE'] = $old; }
}

function t(string $de, ...$args): string {
    static $dict = [];
    $l = lang();
    if ($l !== 'de' && !isset($dict[$l])) { $f = APP_DIR . '/lang/' . $l . '.php'; $dict[$l] = is_file($f) ? (array) require $f : []; }
    $s = $l === 'de' ? $de : ($dict[$l][$de] ?? $de);
    return $args ? vsprintf($s, $args) : $s;
}

/* Wochentage und Monate */
function wd_name(int $w, bool $long = true): string {
    $n = [
        'lb' => [['Sonndeg', 'Méindeg', 'Dënschdeg', 'Mëttwoch', 'Donneschdeg', 'Freideg', 'Samschdeg'], ['So', 'Mé', 'Dë', 'Më', 'Do', 'Fr', 'Sa']],
        'de' => [['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'], ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa']],
        'fr' => [['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'], ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.']],
    ][lang()];
    return $n[$long ? 0 : 1][$w];
}
function mon_short(int $m): string {
    return [
        'lb' => ['', 'Jan', 'Feb', 'Mäe', 'Abr', 'Mee', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'],
        'de' => ['', 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'],
        'fr' => ['', 'janv', 'févr', 'mars', 'avr', 'mai', 'juin', 'juil', 'août', 'sept', 'oct', 'nov', 'déc'],
    ][lang()][$m];
}
/** "Uhr" / "Auer" / "h" hinter einer Uhrzeit */
function oclock(): string { return ['lb' => 'Auer', 'de' => 'Uhr', 'fr' => ''][lang()]; }
function with_oclock(string $time): string { $o = oclock(); return $o === '' ? $time : $time . ' ' . $o; }

/** Kleine Sprachauswahl LB · DE · FR */
function lang_switch(string $class = ''): string {
    $back = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $back = preg_match('#index\.php\?p=[a-z_]+[^"\'<>]*$#', $back, $m) ? $m[0] : '';
    $h = '<nav class="langsw ' . e($class) . '" aria-label="Sprache / Langue">';
    foreach (LANG_SHORT as $k => $s) {
        $h .= '<a href="' . e(url('lang', ['l' => $k] + ($back !== '' ? ['back' => $back] : []))) . '" class="' . (lang() === $k ? 'on' : '') . '" lang="' . $k . '" title="' . e(LANGS[$k]) . '">' . $s . '</a>';
    }
    return $h . '</nav>';
}
