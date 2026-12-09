<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CalendarController;
use App\Controllers\CronController;
use App\Controllers\MedicationController;
use App\Controllers\SettingsController;
use App\Controllers\SupplyController;
use App\Controllers\TodayController;
use App\Support\Router;

/**
 * Route table. Default access is 'user' (signed in and unlocked).
 */
return static function (Router $r): void {
    // F01–F04, F12 — "Bugün" screen and dose logging.
    $r->get('/', [TodayController::class, 'index']);
    $r->post('/dose/take', [TodayController::class, 'take']);
    $r->post('/dose/take-all', [TodayController::class, 'takeAll']);
    $r->post('/dose/undo', [TodayController::class, 'undo']);
    $r->post('/dose/{id}/delete', [TodayController::class, 'delete']);
    $r->get('/dose/time', [TodayController::class, 'editTime']);
    $r->post('/dose/time', [TodayController::class, 'saveTime']);

    // F10, F11, F13 — calendar, summaries, day detail and history editing.
    $r->get('/calendar', [CalendarController::class, 'index']);
    $r->get('/calendar/day/{date}', [CalendarController::class, 'day']);
    $r->post('/calendar/day/{date}/take', [CalendarController::class, 'take']);
    $r->post('/calendar/day/{date}/take-all', [CalendarController::class, 'takeAll']);
    $r->get('/calendar/day/{date}/time', [CalendarController::class, 'editTime']);
    $r->post('/calendar/day/{date}/time', [CalendarController::class, 'saveTime']);

    // F20–F23 — medication, tablets in hand, dose plan, change timeline.
    $r->get('/medication', [MedicationController::class, 'index']);
    $r->get('/medication/choose', [MedicationController::class, 'choose']);
    $r->post('/medication/choose', [MedicationController::class, 'saveChoice']);
    $r->post('/medication/strengths', [MedicationController::class, 'addStrength']);
    $r->post('/medication/strengths/{id}/toggle', [MedicationController::class, 'toggleStrength']);
    $r->post('/medication/plan', [MedicationController::class, 'savePlan']);

    // F24–F26 — box and supply: stock, supplies, prescription report.
    $r->get('/supply', [SupplyController::class, 'index']);
    $r->get('/supply/add', [SupplyController::class, 'addForm']);
    $r->post('/supply/add', [SupplyController::class, 'add']);
    $r->post('/supply/{id}/delete', [SupplyController::class, 'delete']);
    $r->get('/supply/stock', [SupplyController::class, 'stockForm']);
    $r->post('/supply/stock', [SupplyController::class, 'saveStock']);
    $r->get('/supply/prescription', [SupplyController::class, 'prescriptionForm']);
    $r->post('/supply/prescription', [SupplyController::class, 'savePrescription']);

    $r->get('/settings', [SettingsController::class, 'index']);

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
