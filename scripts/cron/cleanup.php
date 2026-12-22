<?php
// Optional cron (daily): php scripts/cron/cleanup.php
// Removes expired reset tokens and usage/audit rows older than retention.
declare(strict_types=1);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$pdo = db();
if (!$pdo) { fwrite(STDERR, "No DB configured\n"); exit(1); }
$pdo->exec("DELETE FROM password_reset_tokens WHERE expires_at < UTC_TIMESTAMP()");
$pdo->exec("DELETE FROM usage_events WHERE event_date < DATE_SUB(UTC_DATE(), INTERVAL 90 DAY)");
$pdo->exec("DELETE FROM audit_logs WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 365 DAY)");
echo "cleanup done\n";
