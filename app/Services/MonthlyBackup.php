<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\BackupLogRepository;
use App\Repositories\SettingsRepository;
use App\Support\App;
use App\Support\Database;
use App\Support\I18n;
use App\Support\LocalTime;
use App\Support\Logger;
use App\Support\Secrets;

/**
 * Monthly e-mail backup (F31): on the 1st, last month's PDF report plus a full
 * backup in one AES-256 encrypted ZIP. Nothing is sent without encryption.
 */
final class MonthlyBackup
{
    public const KIND = 'monthly';
    public const MAX_MAIL_BYTES = 20 * 1024 * 1024;
    public const MIN_PASSWORD = 8;
    private const PASSWORD_KEY = 'backup_password_enc';
    private const ENABLED_KEY = 'monthly_email_backup';

    /** @var callable(string, string, string, array<string, string>): void */
    private $send;

    /**
     * @param callable(string, string, string, array<string, string>): void|null $send defaults to Mailer
     */
    public function __construct(
        private Database $db,
        private BackupService $backups,
        private ?Secrets $secrets,
        ?callable $send = null,
        private ?string $utcNow = null,
        private ?bool $aes = null,
    ) {
        $this->send = $send ?? static function (string $to, string $subject, string $body, array $files): void {
            (new Mailer((array) App::config()->get('mail', [])))->sendText($to, $subject, $body, $files);
        };
    }

    public static function make(?string $utcNow = null): self
    {
        $db = App::db();

        return new self($db, new BackupService($db, new AttachmentStore(), $utcNow), Secrets::fromConfig(), null, $utcNow);
    }

    /**
     * What the settings screen shows.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    public function status(array $user): array
    {
        $uid = (int) $user['id'];
        $log = new BackupLogRepository($this->db);

        return [
            'enabled' => $this->settings()->get($uid, self::ENABLED_KEY) === '1',
            'has_password' => $this->password($uid) !== null,
            'aes' => $this->aes(),
            'zip' => BackupService::zipAvailable(),
            'key' => $this->secrets !== null,
            'month' => $this->month($user),
            'last_ok' => $log->last($uid, self::KIND, BackupLogRepository::OK),
            'last' => $log->last($uid, self::KIND),
        ];
    }

    /** @param array<string, mixed> $user */
    public function setEnabled(array $user, bool $on): void
    {
        $this->settings()->set((int) $user['id'], self::ENABLED_KEY, $on ? '1' : '0');
    }

    /** @param array<string, mixed> $user */
    public function setPassword(array $user, string $password, string $confirm): ?string
    {
        if ($this->secrets === null) {
            return 'backup.error.app_key';
        }
        if (mb_strlen($password) < self::MIN_PASSWORD) {
            return 'backup.error.password_short';
        }
        if (!hash_equals($password, $confirm)) {
            return 'backup.error.password_mismatch';
        }
        $this->settings()->set((int) $user['id'], self::PASSWORD_KEY, $this->secrets->encrypt($password));

        return null;
    }

    /** @param array<string, mixed> $user */
    public function clearPassword(array $user): void
    {
        $this->db->execute('DELETE FROM settings WHERE user_id = ? AND `key` = ?', [(int) $user['id'], self::PASSWORD_KEY]);
    }

    /**
     * Cron entry point and "send now". Returns 'sent', 'skipped' or an error key.
     *
     * @param array<string, mixed> $user
     */
    public function run(array $user, bool $force = false): string
    {
        $uid = (int) $user['id'];
        $month = $this->month($user);
        $log = new BackupLogRepository($this->db);
        if (!$force) {
            if ($this->settings()->get($uid, self::ENABLED_KEY) !== '1' || $log->hasSuccess($uid, self::KIND, $month)) {
                return 'skipped';
            }
            $dayAgo = gmdate('Y-m-d H:i:s', strtotime($this->utc() . ' UTC') - 86400);
            if ($log->lastFailureSince($uid, self::KIND, $month, $dayAgo)) {
                return 'skipped';
            }
        }
        $password = $this->password($uid);
        if (!$this->aes()) {
            return $force ? 'backup.error.no_aes' : 'skipped';
        }
        if ($password === null) {
            return $force ? 'backup.error.no_password' : 'skipped';
        }

        $i18n = App::i18n();
        $previous = $i18n->locale();
        if (I18n::isSupported((string) $user['locale'])) {
            $i18n->setLocale((string) $user['locale']);
        }
        $zipPath = (string) tempnam(BackupService::tempDir(), 'mb');
        try {
            [$from, $to] = self::range($month);
            $doctor = new DoctorService($this->db, $this->utcNow);
            $pdf = (new ReportPdf())->render($doctor->report($user, $from, $to));
            $label = t('date.month.' . (int) substr($month, 5, 2)) . ' ' . substr($month, 0, 4);
            $extra = ['report.pdf' => $pdf];
            $res = $this->backups->write($user, $zipPath, $password, $extra);
            if ($res['size'] > self::MAX_MAIL_BYTES) {
                $res = $this->backups->write($user, $zipPath, $password, $extra, false);
            }
            $body = t('backup.mail.body', ['month' => $label]) . "\n\n"
                . ($res['attachments'] ? '' : t('backup.mail.no_files') . "\n\n")
                . t('backup.mail.how') . "\n\n" . t('app.name') . ' · ' . t('app.byline') . "\n" . t('app.disclaimer');
            ($this->send)(
                (string) $user['email'],
                t('backup.mail.subject', ['month' => $label]),
                $body,
                ['BKtiroid-' . $month . '.zip' => $zipPath]
            );
            $log->add($uid, self::KIND, BackupLogRepository::OK, $month, $res['attachments'] ? null : 'no_files', $res['size'], $this->utcNow);

            return 'sent';
        } catch (\Throwable $e) {
            Logger::warning('Monthly backup failed: ' . preg_replace('#\S+@\S+#', '[email]', $e->getMessage()));
            $log->add($uid, self::KIND, BackupLogRepository::FAILED, $month, 'send', null, $this->utcNow);

            return 'backup.error.send';
        } finally {
            @unlink($zipPath);
            $i18n->setLocale($previous);
        }
    }

    /** Previous month in the user's time zone, "YYYY-MM". @param array<string, mixed> $user */
    public function month(array $user): string
    {
        $today = LocalTime::now((string) $user['timezone'], $this->utcNow);

        return $today->modify('first day of this month')->modify('-1 month')->format('Y-m');
    }

    /** @return array{0: string, 1: string} first and last day of "YYYY-MM" */
    public static function range(string $month): array
    {
        $first = new \DateTimeImmutable($month . '-01');

        return [$first->format('Y-m-d'), $first->modify('last day of this month')->format('Y-m-d')];
    }

    private function password(int $uid): ?string
    {
        $stored = $this->settings()->get($uid, self::PASSWORD_KEY);

        return $stored === null || $this->secrets === null ? null : $this->secrets->decrypt($stored);
    }

    private function aes(): bool
    {
        return $this->aes ?? BackupService::aesSupported();
    }

    private function settings(): SettingsRepository
    {
        return new SettingsRepository($this->db);
    }

    private function utc(): string
    {
        return $this->utcNow ?? gmdate('Y-m-d H:i:s');
    }
}
