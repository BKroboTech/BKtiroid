<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\BackupLogRepository;
use App\Services\AttachmentStore;
use App\Services\BackupService;
use App\Services\CsvExport;
use App\Services\MonthlyBackup;
use App\Support\App;
use App\Support\Kernel;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Settings › Backup: monthly e-mail backup, full export / restore, CSV (F31–F33).
 */
final class BackupController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $tz = (string) $user['timezone'];
        $status = MonthlyBackup::make()->status($user);
        foreach (['last_ok', 'last'] as $k) {
            if ($status[$k] !== null) {
                $status[$k]['local'] = LocalTime::fromUtc((string) $status[$k]['created_at'], $tz);
            }
        }
        $safety = array_map(static fn (array $f): array => $f + ['local' => LocalTime::fromUtc(gmdate('Y-m-d H:i:s', $f['time']), $tz)], $this->backups()->safetyFiles((int) $user['id']));

        return Response::html(View::render('settings/backup', [
            'title' => t('backup.title'),
            'user' => $user,
            'status' => $status,
            'safety' => $safety,
            'lastExport' => (new BackupLogRepository(App::db()))->last((int) $user['id'], 'export', BackupLogRepository::OK),
            'flash' => Session::flash('backup'),
            'flashParams' => Session::flash('backup_params'),
            'error' => Session::flash('backup_error'),
            'nav' => 'settings',
        ]));
    }

    public function export(Request $request): Response
    {
        $user = $this->user();
        if (!BackupService::zipAvailable()) {
            return $this->back('backup.error.no_zip', true);
        }
        $path = (string) tempnam(BackupService::tempDir(), 'bk');
        try {
            $res = $this->backups()->write($user, $path);
            $this->backups()->log((int) $user['id'], 'export', BackupLogRepository::OK, null, $res['size']);

            return self::download($path, 'application/zip', 'BKtiroid-' . t('backup.file') . '-' . LocalTime::today((string) $user['timezone']) . '.zip');
        } finally {
            @unlink($path);
        }
    }

    public function csv(Request $request): Response
    {
        $user = $this->user();
        if (!BackupService::zipAvailable()) {
            return $this->back('backup.error.no_zip', true);
        }
        $path = (string) tempnam(BackupService::tempDir(), 'csv');
        try {
            $size = (new CsvExport(App::db()))->zip($user, $path);
            $this->backups()->log((int) $user['id'], 'csv', BackupLogRepository::OK, null, $size);

            return self::download($path, 'application/zip', 'BKtiroid-' . t('backup.csv_file') . '-' . LocalTime::today((string) $user['timezone']) . '.zip');
        } finally {
            @unlink($path);
        }
    }

    public function import(Request $request): Response
    {
        $user = $this->user();
        if ($request->input('confirm') !== '1') {
            return $this->back('backup.error.confirm', true);
        }
        $f = $_FILES['backup'] ?? null;
        $error = is_array($f) ? (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return $this->back('backup.error.upload_size', true);
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            return $this->back('backup.error.no_file', true);
        }
        if (!BackupService::zipAvailable()) {
            return $this->back('backup.error.no_zip', true);
        }
        $res = $this->backups()->restore($user, (string) $f['tmp_name'], (string) ($request->input('password') ?? ''));
        $this->backups()->log((int) $user['id'], 'import', $res['error'] === null ? BackupLogRepository::OK : BackupLogRepository::FAILED, null, null, $res['error']);
        if ($res['error'] !== null) {
            return $this->back($res['error'], true);
        }
        Session::flash('backup_params', json_encode([
            'doses' => $res['counts']['dose_logs'] ?? 0,
            'labs' => $res['counts']['lab_results'] ?? 0,
            'files' => $res['counts']['attachments'] ?? 0,
            'skipped' => $res['skipped'],
        ]));

        return $this->back($res['skipped'] > 0 ? 'backup.flash.restored_skipped' : 'backup.flash.restored');
    }

    public function monthly(Request $request): Response
    {
        $service = MonthlyBackup::make();
        $user = $this->user();
        $action = (string) $request->input('action');
        if ($action === 'password') {
            $err = $service->setPassword($user, (string) $request->input('password'), (string) $request->input('password_confirm'));

            return $err === null ? $this->back('backup.flash.password') : $this->back($err, true);
        }
        if ($action === 'clear_password') {
            $service->clearPassword($user);

            return $this->back('backup.flash.password_cleared');
        }
        if ($action === 'send') {
            $res = $service->run($user, true);

            return $res === 'sent' ? $this->back('backup.flash.sent') : $this->back($res, true);
        }
        $service->setEnabled($user, $request->input('enabled') === '1');

        return $this->back('backup.flash.saved');
    }

    public function safety(Request $request): Response
    {
        $user = $this->user();
        $path = $this->backups()->safetyPath((int) $user['id'], (string) $request->param('name'));
        if ($path === null) {
            return Response::text(t('lab.error.not_found'), 404);
        }

        return self::download($path, 'application/zip', (string) $request->param('name'));
    }

    private static function download(string $path, string $mime, string $name): Response
    {
        $body = (string) file_get_contents($path);

        return new Response($body, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($body),
            'Content-Disposition' => "attachment; filename=\"backup.zip\"; filename*=UTF-8''" . rawurlencode($name),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function back(string $key, bool $error = false): Response
    {
        Session::flash($error ? 'backup_error' : 'backup', $key);

        return Response::redirect('/settings/backup');
    }

    private function backups(): BackupService
    {
        return new BackupService(App::db(), new AttachmentStore());
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }
}
