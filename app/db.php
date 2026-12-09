<?php
declare(strict_types=1);

function db(): PDO {
    static $pdo = null;
    if ($pdo) { return $pdo; }
    $c = cfg('db');
    if (($c['driver'] ?? 'sqlite') === 'mysql') {
        $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
    } else {
        $pdo = new PDO('sqlite:' . $c['sqlite']);
        $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    db_migrate($pdo, ($c['driver'] ?? 'sqlite'));
    return $pdo;
}

function db_all(string $sql, array $p = []): array { $s = db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function db_one(string $sql, array $p = []): ?array { $s = db()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null; }
function db_val(string $sql, array $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s->fetchColumn(); }
function db_exec(string $sql, array $p = []): int { $s = db()->prepare($sql); $s->execute($p); return $s->rowCount(); }
function db_insert(string $table, array $row): int {
    $cols = array_keys($row);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    db_exec($sql, array_values($row));
    return (int) db()->lastInsertId();
}
function db_update(string $table, int $id, array $row): void {
    $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($row)));
    db_exec("UPDATE $table SET $set WHERE id = ?", [...array_values($row), $id]);
}

/** Schema-Schritte. Neue Aenderungen immer als neuen Schritt anhaengen und nie alte aendern. */
function db_migrate(PDO $pdo, string $driver): void {
    $pk = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $tail = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
    $version = 0;
    try { $version = (int) $pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn(); } catch (Throwable $e) {}

    $steps = [
        1 => [
            "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(100) PRIMARY KEY, v TEXT)$tail",
            "CREATE TABLE IF NOT EXISTS users (
                id $pk,
                email VARCHAR(190) NOT NULL UNIQUE,
                name VARCHAR(190) NOT NULL,
                phone VARCHAR(60) DEFAULT '',
                role VARCHAR(20) NOT NULL DEFAULT 'staff',
                active INT NOT NULL DEFAULT 1,
                password_hash VARCHAR(255) NULL,
                token_hash VARCHAR(64) NULL,
                token_purpose VARCHAR(20) NULL,
                token_expires VARCHAR(20) NULL,
                invited_at VARCHAR(20) NULL,
                notes TEXT,
                last_login VARCHAR(20) NULL,
                created_at VARCHAR(20) NOT NULL
            )$tail",
            "CREATE TABLE IF NOT EXISTS login_attempts (
                id $pk,
                ip VARCHAR(64) NOT NULL,
                email VARCHAR(190) NOT NULL,
                at INT NOT NULL
            )$tail",
            "CREATE TABLE IF NOT EXISTS events (
                id $pk,
                title VARCHAR(255) NOT NULL,
                start_at VARCHAR(20) NULL,
                end_at VARCHAR(20) NULL,
                location VARCHAR(255) DEFAULT '',
                address VARCHAR(255) DEFAULT '',
                meet_point VARCHAR(255) DEFAULT '',
                dresscode VARCHAR(255) DEFAULT '',
                contact_name VARCHAR(190) DEFAULT '',
                contact_phone VARCHAR(60) DEFAULT '',
                info TEXT,
                image VARCHAR(190) DEFAULT '',
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                notes TEXT,
                created_at VARCHAR(20) NOT NULL
            )$tail",
            "CREATE TABLE IF NOT EXISTS shifts (
                id $pk,
                event_id INT NOT NULL,
                position VARCHAR(120) NOT NULL,
                start_at VARCHAR(20) NOT NULL,
                end_at VARCHAR(20) NOT NULL,
                needed INT NOT NULL DEFAULT 1,
                released INT NOT NULL DEFAULT 0,
                notes TEXT,
                created_at VARCHAR(20) NOT NULL,
                FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
            )$tail",
            "CREATE TABLE IF NOT EXISTS assignments (
                id $pk,
                shift_id INT NOT NULL,
                user_id INT NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                note VARCHAR(255) DEFAULT '',
                created_at VARCHAR(20) NOT NULL,
                updated_at VARCHAR(20) NOT NULL,
                UNIQUE (shift_id, user_id),
                FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )$tail",
        ],
        // 1.1.0: gespeicherte Orte (Standard: Patinoire Kockelscheuer) und Webseite des Orts am Event
        2 => [
            "CREATE TABLE IF NOT EXISTS locations (
                id $pk,
                name VARCHAR(190) NOT NULL,
                address VARCHAR(255) DEFAULT '',
                url VARCHAR(500) DEFAULT '',
                is_default INT NOT NULL DEFAULT 0,
                created_at VARCHAR(20) NOT NULL
            )$tail",
            "ALTER TABLE events ADD COLUMN location_url VARCHAR(500) DEFAULT ''",
            "INSERT INTO locations (name, address, url, is_default, created_at) VALUES ('Patinoire Kockelscheuer', '42, rue de Bettembourg, L-1899 Luxembourg', 'https://www.kockelscheuer.com/de', 1, '" . date('Y-m-d H:i:s') . "')",
        ],
        // 1.2.0: Sprache pro Person (lb, de, fr; leer = Standard des Portals)
        3 => [
            "ALTER TABLE users ADD COLUMN lang VARCHAR(5) DEFAULT ''",
        ],
        // 1.2.0: Rolle Administrator (voller Zugang, unsichtbar) – der erste Admin aus der Ersteinrichtung wird Administrator; Neuigkeiten
        4 => [
            "UPDATE users SET role = 'superadmin' WHERE id = (SELECT MIN(id) FROM users WHERE role = 'admin')",
            "CREATE TABLE IF NOT EXISTS news (
                id $pk,
                title VARCHAR(255) NOT NULL,
                body TEXT,
                event_id INT NULL,
                pinned INT NOT NULL DEFAULT 0,
                created_by INT NULL,
                mailed_at VARCHAR(20) NULL,
                created_at VARCHAR(20) NOT NULL,
                updated_at VARCHAR(20) NOT NULL
            )$tail",
        ],
        // 1.3.0: geheimer Schluessel pro Event fuer QR-Code/Link (Selbst-Registrierung) und Herkunft eines Kontos
        5 => [
            "ALTER TABLE events ADD COLUMN join_key VARCHAR(40) DEFAULT ''",
            "ALTER TABLE users ADD COLUMN source VARCHAR(20) DEFAULT 'invite'",
        ],
    ];
    $last = max(array_keys($steps));
    if ($version >= $last) { return; }
    foreach ($steps as $n => $sqls) {
        if ($n <= $version) { continue; }
        foreach ($sqls as $q) { $pdo->exec($q); }
        $pdo->exec("DELETE FROM settings WHERE k = 'schema_version'");
        $pdo->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '" . $n . "')");
    }
}
