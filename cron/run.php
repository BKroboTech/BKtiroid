<?php

declare(strict_types=1);

/*
 * CLI cron entry. Add to the hosting panel, every 15 minutes:
 *   php /path/to/bktiroid/cron/run.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

if (!\App\Support\Paths::isInstalled()) {
    fwrite(STDERR, "BKtiroid is not installed.\n");
    exit(1);
}

// Apply pending migrations first, like the web front controller does.
\App\Support\SchemaUpdater::ensureCurrent(static fn (): \App\Support\Database => \App\Support\App::db());

echo (new \App\Services\CronRunner())->run(), PHP_EOL;
