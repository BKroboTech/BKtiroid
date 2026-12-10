<?php

declare(strict_types=1);

use App\Support\App;
use App\Support\Config;
use App\Support\I18n;
use App\Support\Kernel;
use App\Support\Logger;
use App\Support\Paths;
use App\Support\Router;

/*
 * Bootstrap shared by the web front controller and the CLI cron entry.
 * Returns the HTTP kernel.
 */

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "BKtiroid: vendor/ is missing. Upload the release package (it includes vendor/) or run 'composer install'.";
    exit(1);
}
require $autoload;

Paths::setRoot($root);

// Store and compute everything in UTC; local "days" use the user's time zone explicitly (SPEC §6.4).
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

$config = Config::load(Paths::configFile());
$debug = (bool) $config->get('app.debug', false);

error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
        Logger::warning('Deprecated: ' . $message, ['file' => basename($file) . ':' . $line]);

        return true;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(static function (Throwable $e): void {
    Logger::error('Uncaught ' . get_class($e) . ': ' . $e->getMessage(), ['file' => basename($e->getFile()) . ':' . $e->getLine()]);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(500);
    }
});

App::init($config, new I18n($root . '/lang', (string) $config->get('app.locale', I18n::FALLBACK)));

$router = new Router();
(require __DIR__ . '/routes.php')($router);

return new Kernel($router);
