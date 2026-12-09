<?php
// Cronjob per Shell: php /pfad/zu/eventcrew/cron/cron.php  (prueft stuendlich auf Updates)
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
echo json_encode(['update' => update_cron()]), PHP_EOL;
