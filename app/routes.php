<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CronController;
use App\Controllers\HomeController;
use App\Support\Router;

/**
 * Route table. Default access is 'user' (signed in and unlocked).
 */
return static function (Router $r): void {
    $r->get('/', [HomeController::class, 'index']);

    // F30 — password sign-in on new devices, PIN on remembered devices.
    $r->get('/login', [AuthController::class, 'showLogin'], ['access' => 'guest']);
    $r->post('/login', [AuthController::class, 'login'], ['access' => 'guest']);
    $r->get('/pin', [AuthController::class, 'showPin'], ['access' => 'device']);
    $r->post('/pin', [AuthController::class, 'pin'], ['access' => 'device']);
    $r->post('/lock', [AuthController::class, 'lock']);
    $r->post('/logout', [AuthController::class, 'logout']);

    // Web-cron entry for hosts that can only call URLs (token-authenticated, SPEC §9.2).
    $r->get('/cron/run', [CronController::class, 'run'], ['access' => 'public', 'csrf' => false]);
};
