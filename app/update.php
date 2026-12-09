<?php
declare(strict_types=1);

/**
 * Selbst-Update ueber GitHub-Releases.
 * Neue Version = GitHub-Release mit Tag "v1.2.3" und (optional) Anhang "t24-team-portal.zip".
 * Geschuetzt bleiben immer: data/ (Datenbank, Unterschriften, Schluessel) und app/config.php.
 */

function app_version(): string { return (string) (require APP_DIR . '/version.php'); }

function upd_cfg(): array {
    return [
        'repo'  => (string) (cfg('update_repo') ?: ''),          // z. B. "ticket24lu/eventcrew-portal"
        'token' => (string) (cfg('update_token') ?: ''),         // GitHub-Token (nur Lesen), fuer private Repos
        'auto'  => (bool) cfg('update_auto', true),
    ];
}

function gh_request(string $url, bool $binary = false): array {
    $c = upd_cfg();
    $h = ['User-Agent: EventCrew-Portal', 'X-GitHub-Api-Version: 2022-11-28', 'Accept: ' . ($binary ? 'application/octet-stream' : 'application/vnd.github+json')];
    if ($c['token'] !== '') { $h[] = 'Authorization: Bearer ' . $c['token']; }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => $h]);
    // Authorization nur an github.com senden (curl entfernt ihn bei Weiterleitung auf andere Hosts)
    if (defined('CURLOPT_UNRESTRICTED_AUTH')) { curl_setopt($ch, CURLOPT_UNRESTRICTED_AUTH, false); }
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [$code, $body === false ? '' : (string) $body, $err];
}

/** Prueft auf eine neue Version. Gibt Release-Infos zurueck oder ['error' => ...]. */
function update_check(): array {
    $c = upd_cfg();
    if (!preg_match('#^[\w.-]+/[\w.-]+$#', $c['repo'])) { return ['error' => 'Kein Update-Repository eingetragen.']; }
    [$code, $body, $err] = gh_request(rtrim((string) ($GLOBALS['CFG']['github_api'] ?? 'https://api.github.com'), '/') . '/repos/' . $c['repo'] . '/releases/latest');
    if ($code !== 200) {
        $msg = $code === 404 ? 'Kein Release gefunden (oder Token hat keinen Zugriff).' : ($code === 401 ? 'GitHub-Token ungültig oder abgelaufen.' : ('GitHub nicht erreichbar: ' . ($err ?: 'HTTP ' . $code)));
        setting_set('update_last_error', date('d.m.Y H:i') . ' – ' . $msg);
        return ['error' => $msg];
    }
    $r = json_decode($body, true);
    $ver = ltrim((string) ($r['tag_name'] ?? ''), 'vV');
    $asset = null;
    foreach ((array) ($r['assets'] ?? []) as $a) { if (str_ends_with((string) $a['name'], '.zip')) { $asset = $a; break; } }
    $info = [
        'version' => $ver, 'name' => (string) ($r['name'] ?? $ver), 'notes' => (string) ($r['body'] ?? ''),
        'published' => (string) ($r['published_at'] ?? ''),
        'download' => $asset ? rtrim((string) ($GLOBALS['CFG']['github_api'] ?? 'https://api.github.com'), '/') . '/repos/' . $c['repo'] . '/releases/assets/' . $asset['id'] : (string) ($r['zipball_url'] ?? ''),
        'is_asset' => (bool) $asset,
        'newer' => $ver !== '' && version_compare($ver, app_version(), '>'),
    ];
    setting_set('update_last_check', now());
    setting_set('update_latest', json_encode($info));
    setting_set('update_last_error', '');
    return $info;
}

function rrmdir(string $d): void {
    if (!is_dir($d)) { return; }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($d);
}

/** Pfade, die ein Update nie anfasst */
function upd_protected(string $rel): bool {
    $rel = str_replace('\\', '/', $rel);
    return $rel === 'app/config.php' || str_starts_with($rel, 'data/') || $rel === 'data' || str_starts_with($rel, '.git');
}

/** Sichert den aktuellen Programmcode (ohne data/) nach data/backups/. */
function update_backup(): string {
    $root = dirname(APP_DIR);
    @mkdir(DATA_DIR . '/backups', 0770, true);
    $file = DATA_DIR . '/backups/portal-' . app_version() . '-' . date('Ymd-His') . '.zip';
    $z = new ZipArchive();
    if ($z->open($file, ZipArchive::CREATE) !== true) { throw new RuntimeException('Sicherung konnte nicht angelegt werden.'); }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($root) + 1);
        if ($f->isFile() && !upd_protected($rel)) { $z->addFile($f->getPathname(), $rel); }
    }
    $z->close();
    // nur die letzten 5 Sicherungen behalten
    $all = glob(DATA_DIR . '/backups/portal-*.zip') ?: [];
    usort($all, fn($a, $b) => filemtime($b) <=> filemtime($a));
    foreach (array_slice($all, 5) as $old) { @unlink($old); }
    return $file;
}

/** Kopiert Dateien aus einem entpackten Paket ins Portal (ueberspringt geschuetzte Pfade). */
function update_copy(string $src): int {
    $root = dirname(APP_DIR); $n = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($src) + 1));
        if (upd_protected($rel) || str_contains($rel, '..')) { continue; }
        $dest = $root . '/' . $rel;
        if ($f->isDir()) { if (!is_dir($dest)) { @mkdir($dest, 0775, true); } continue; }
        if (!@copy($f->getPathname(), $dest)) { throw new RuntimeException('Datei konnte nicht geschrieben werden: ' . $rel); }
        $n++;
    }
    if (function_exists('opcache_reset')) { @opcache_reset(); }
    return $n;
}

/** Entpackt eine ZIP und findet den Portal-Ordner (der app/bootstrap.php enthaelt). */
function update_extract(string $zipFile): array {
    $tmp = DATA_DIR . '/update-tmp';
    rrmdir($tmp); @mkdir($tmp, 0770, true);
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) { throw new RuntimeException('Update-Paket ist keine gültige ZIP-Datei.'); }
    for ($i = 0; $i < $z->numFiles; $i++) {
        $n = (string) $z->getNameIndex($i);
        if (str_contains($n, '..') || str_starts_with($n, '/')) { $z->close(); throw new RuntimeException('Update-Paket enthält ungültige Pfade.'); }
    }
    $z->extractTo($tmp); $z->close();
    $found = null;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getFilename() === 'bootstrap.php' && basename($f->getPath()) === 'app') {
            $cand = dirname($f->getPath());
            if (is_file($cand . '/public/index.php') && is_file($cand . '/app/version.php')) { $found = $cand; break; }
        }
    }
    if (!$found) { rrmdir($tmp); throw new RuntimeException('Im Update-Paket wurde kein Portal gefunden.'); }
    return [$tmp, $found];
}

/** Laedt die neueste Version und installiert sie. */
function update_install(?array $info = null, string $by = 'admin'): array {
    $lock = DATA_DIR . '/update.lock';
    if (is_file($lock) && filemtime($lock) > time() - 600) { return ['ok' => false, 'message' => 'Ein Update läuft bereits.']; }
    touch($lock);
    $tmp = null;
    try {
        $info = $info ?: update_check();
        if (!empty($info['error'])) { throw new RuntimeException($info['error']); }
        if (empty($info['newer'])) { throw new RuntimeException('Du hast bereits die neueste Version (' . app_version() . ').'); }
        foreach (['app', 'public', 'cron'] as $d) {
            if (!is_writable(dirname(APP_DIR) . '/' . $d)) { throw new RuntimeException("Ordner „{$d}“ ist für PHP nicht beschreibbar – Update nicht möglich."); }
        }
        [$code, $bin, $err] = gh_request($info['download'], $info['is_asset']);
        if ($code !== 200 || strlen($bin) < 1000) { throw new RuntimeException('Download fehlgeschlagen: ' . ($err ?: 'HTTP ' . $code)); }
        $zf = DATA_DIR . '/update-download.zip';
        file_put_contents($zf, $bin);
        [$tmp, $src] = update_extract($zf);
        $newVer = (string) (require $src . '/app/version.php');
        if (version_compare($newVer, app_version(), '<=')) { throw new RuntimeException("Paket enthält Version {$newVer}, installiert ist " . app_version() . '.'); }
        $from = app_version();
        $backup = update_backup();
        $n = update_copy($src);
        @unlink($zf);
        update_log("Update {$from} → {$newVer} installiert ({$n} Dateien, {$by}). Sicherung: " . basename($backup));
        setting_set('update_last_error', '');
        return ['ok' => true, 'message' => "Version {$newVer} installiert.", 'from' => $from, 'to' => $newVer];
    } catch (Throwable $e) {
        update_log('FEHLER: ' . $e->getMessage());
        setting_set('update_last_error', date('d.m.Y H:i') . ' – ' . $e->getMessage());
        return ['ok' => false, 'message' => $e->getMessage()];
    } finally {
        if ($tmp) { rrmdir($tmp); }
        @unlink($lock);
    }
}

/** Stellt die letzte Sicherung wieder her. */
function update_rollback(string $file): array {
    $file = DATA_DIR . '/backups/' . basename($file);
    if (!is_file($file)) { return ['ok' => false, 'message' => 'Sicherung nicht gefunden.']; }
    $tmp = DATA_DIR . '/update-tmp';
    try {
        rrmdir($tmp); @mkdir($tmp, 0770, true);
        $z = new ZipArchive();
        if ($z->open($file) !== true) { throw new RuntimeException('Sicherung ist beschädigt.'); }
        $z->extractTo($tmp); $z->close();
        $n = update_copy($tmp);
        update_log('Wiederhergestellt aus ' . basename($file) . " ({$n} Dateien).");
        return ['ok' => true, 'message' => 'Sicherung ' . basename($file) . ' wiederhergestellt.'];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    } finally { rrmdir($tmp); }
}

function update_log(string $m): void { @file_put_contents(DATA_DIR . '/update.log', date('Y-m-d H:i:s') . ' ' . $m . PHP_EOL, FILE_APPEND); }

/** Vom Cronjob aufgerufen: max. 1x pro Stunde pruefen, bei "automatisch" direkt installieren. */
function update_cron(): ?array {
    $c = upd_cfg();
    if ($c['repo'] === '' || (int) strtotime((string) setting('update_last_check', '2000-01-01')) > time() - 3600) { return null; }
    $info = update_check();
    if (!empty($info['newer']) && $c['auto']) { return update_install($info, 'automatisch'); }
    return ['ok' => true, 'checked' => true, 'newer' => !empty($info['newer'])];
}
