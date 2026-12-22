<?php

declare(strict_types=1);

use App\Controllers\AppointmentController;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\CalendarController;
use App\Controllers\CronController;
use App\Controllers\DoctorController;
use App\Controllers\LabController;
use App\Controllers\MedicationController;
use App\Controllers\NotificationController;
use App\Controllers\PwaController;
use App\Controllers\SecurityController;
use App\Controllers\SettingsController;
use App\Controllers\ShareController;
use App\Controllers\ShortcutController;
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
    $r->post('/dose/snooze', [TodayController::class, 'snooze']);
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

    // F14–F19 — lab results, documents, chart with dose strip, weight.
    $r->get('/labs', [LabController::class, 'index']);
    $r->get('/labs/add', [LabController::class, 'addForm']);
    $r->post('/labs/add', [LabController::class, 'add']);
    $r->get('/labs/session/{id}', [LabController::class, 'session']);
    $r->post('/labs/session/{id}', [LabController::class, 'updateSession']);
    $r->post('/labs/session/{id}/delete', [LabController::class, 'deleteSession']);
    $r->post('/labs/session/{id}/results', [LabController::class, 'addResults']);
    $r->post('/labs/session/{id}/files', [LabController::class, 'addFile']);
    $r->post('/labs/result/{id}/delete', [LabController::class, 'deleteResult']);
    $r->get('/labs/file/{id}', [LabController::class, 'download']);
    $r->post('/labs/file/{id}/delete', [LabController::class, 'deleteFile']);
    $r->get('/labs/tests', [LabController::class, 'testsForm']);
    $r->post('/labs/tests', [LabController::class, 'addTest']);
    $r->post('/labs/tests/{id}/toggle', [LabController::class, 'toggleTest']);
    $r->post('/labs/weight', [LabController::class, 'addWeight']);
    $r->post('/labs/weight/{id}/delete', [LabController::class, 'deleteWeight']);

    // F27–F29 — doctor view, PDF report, share links.
    $r->get('/doctor', [DoctorController::class, 'index']);
    $r->get('/doctor/report', [DoctorController::class, 'report']);
    $r->post('/doctor/share', [DoctorController::class, 'share']);
    $r->post('/doctor/share/{id}/revoke', [DoctorController::class, 'revoke']);

    // F09 — next lab test and doctor appointments.
    $r->get('/appointments', [AppointmentController::class, 'index']);
    $r->post('/appointments', [AppointmentController::class, 'add']);
    $r->post('/appointments/{id}/delete', [AppointmentController::class, 'delete']);

    $r->get('/settings', [SettingsController::class, 'index']);
    $r->post('/settings/theme', [SettingsController::class, 'theme']);
    $r->post('/settings/locale', [SettingsController::class, 'locale']);
    $r->post('/settings/language', [SettingsController::class, 'language']);

    // SPEC §10.2 — password, PIN, remembered devices.
    $r->get('/settings/security', [SecurityController::class, 'index']);
    $r->post('/settings/security/password', [SecurityController::class, 'password']);
    $r->post('/settings/security/pin', [SecurityController::class, 'pin']);
    $r->post('/settings/security/devices/{id}/forget', [SecurityController::class, 'forget']);

    // F31–F33 — monthly e-mail backup, full export / restore, CSV.
    $r->get('/settings/backup', [BackupController::class, 'index']);
    $r->post('/settings/backup/export', [BackupController::class, 'export']);
    $r->post('/settings/backup/csv', [BackupController::class, 'csv']);
    $r->post('/settings/backup/import', [BackupController::class, 'import']);
    $r->post('/settings/backup/monthly', [BackupController::class, 'monthly']);
    $r->get('/settings/backup/safety/{name}', [BackupController::class, 'safety']);

    // F05–F08 — reminder settings, push devices, Shortcuts status URL.
    $r->get('/settings/notifications', [NotificationController::class, 'index']);
    $r->post('/settings/notifications', [NotificationController::class, 'save']);
    $r->post('/settings/notifications/test', [NotificationController::class, 'test']);
    $r->post('/settings/notifications/shortcut', [NotificationController::class, 'regenerateShortcut']);
    $r->post('/settings/notifications/shortcut/revoke', [NotificationController::class, 'revokeShortcut']);
    $r->post('/push/subscribe', [NotificationController::class, 'subscribe']);
    $r->post('/push/unsubscribe', [NotificationController::class, 'unsubscribe']);
    $r->post('/push/{id}/delete', [NotificationController::class, 'deleteDevice']);

    // F30 — password sign-in on new devices, PIN on remembered devices.
    $r->get('/login', [AuthController::class, 'showLogin'], ['access' => 'guest']);
    $r->post('/login', [AuthController::class, 'login'], ['access' => 'guest']);
    $r->get('/pin', [AuthController::class, 'showPin'], ['access' => 'device']);
    $r->post('/pin', [AuthController::class, 'pin'], ['access' => 'device']);
    // F34, F35 — language and theme before signing in (v1.2.0).
    $r->post('/guest/language', [AuthController::class, 'language'], ['access' => 'guest']);
    $r->post('/guest/theme', [AuthController::class, 'theme'], ['access' => 'guest']);
    $r->post('/lock', [AuthController::class, 'lock']);
    $r->post('/logout', [AuthController::class, 'logout']);

    // Web-cron entry for hosts that can only call URLs (token-authenticated, SPEC §9.2).
    // F35–F36 — language-aware manifest and the offline page (no personal data).
    $r->get('/manifest.webmanifest', [PwaController::class, 'manifest'], ['access' => 'public']);
    $r->get('/offline', [PwaController::class, 'offline'], ['access' => 'public']);

    // F29 — read-only doctor view behind a time-limited link (token-authenticated, SPEC §10.4).
    $r->get('/s/{token}', [ShareController::class, 'show'], ['access' => 'public', 'csrf' => false]);
    $r->get('/s/{token}/file/{id}', [ShareController::class, 'file'], ['access' => 'public', 'csrf' => false]);

    // F08 — read-only status for the iPhone Shortcuts automation (token-authenticated, SPEC §9.3).
    $r->get('/api/shortcut/status', [ShortcutController::class, 'status'], ['access' => 'public', 'csrf' => false]);
    $r->get('/cron/run', [CronController::class, 'run'], ['access' => 'public', 'csrf' => false]);
};
