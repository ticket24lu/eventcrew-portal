<?php
// OPTIONAL. Das Portal braucht diese Datei nicht – alles wird im Admin-Portal unter
// "Einstellungen" eingestellt. Nur wenn du MySQL statt SQLite willst, diese Datei
// nach app/config.php kopieren und anpassen.
return [
    'db' => [
        'driver' => 'mysql',          // 'sqlite' (Standard, keine Einrichtung) oder 'mysql'
        'host'   => 'localhost',
        'name'   => 't24team',
        'user'   => '',
        'pass'   => '',
    ],
];
