<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\AttachmentRepository;
use App\Repositories\BackupLogRepository;
use App\Repositories\ChangeEventRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\LabRepository;
use App\Repositories\LabTestRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Repositories\WeightRepository;
use App\Services\AttachmentStore;
use App\Services\BackupService;
use App\Services\CsvExport;
use App\Services\DoseService;
use App\Services\LabCatalog;
use App\Services\LabService;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Services\MonthlyBackup;
use App\Support\Database;
use App\Support\Secrets;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * Full backup, restore, CSV and the monthly e-mail backup (F31–F33) against a real
 * database. Sample data only. Clock: 2026-12-09 10:00 in Istanbul.
 */
final class BackupFlowTest extends TestCase
{
    private const NOW = '2026-12-09 07:00:00';
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private string $dir;
    private AttachmentStore $files;

    protected function setUp(): void
    {
        if (!class_exists(ZipArchive::class)) {
            self::markTestSkipped('PHP zip extension not loaded.');
        }
        $this->db = TestDatabase::fresh();
        $this->dir = sys_get_temp_dir() . '/bkt-backup-' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/uploads', 0777, true);
        $this->files = new AttachmentStore($this->dir . '/uploads');

        $users = new UserRepository($this->db);
        $id = $users->create([
            'name' => 'Örnek Kişi', 'email' => 'ornek@example.com', 'password_hash' => 'hash-a', 'pin_hash' => 'pin-a',
            'locale' => 'tr', 'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $users->find($id);
        (new SettingsRepository($this->db))->seedDefaults($id);
        $meds = new MedicationService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new SettingsRepository($this->db),
            new MedicationCatalog(), new ChangeEventRepository($this->db), '2026-11-01 05:00:00'
        );
        $medId = (int) $meds->choose($this->user, 'euthyrox', null, null, '2026-11-01');
        $ids = [];
        foreach ((new MedicationRepository($this->db))->strengths($medId) as $s) {
            $ids[(int) $s['strength_ug']] = (int) $s['id'];
        }
        $meds->toggleStrength($this->user, $ids[100]);
        self::assertNull($meds->savePlan($this->user, 'daily', ['all' => [$ids[100] => 1]], '2026-11-01', null));
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $date) {
            (new DoseService(
                new MedicationRepository($this->db), new DosePlanRepository($this->db), new DoseLogRepository($this->db),
                new SettingsRepository($this->db), $date . ' 05:00:00'
            ))->takeAll($this->user);
        }
        $labs = $this->labs();
        $tsh = 0;
        foreach ($labs->tests($this->user) as $t) {
            $tsh = $t['code'] === 'TSH' ? $t['id'] : $tsh;
        }
        $src = tempnam(sys_get_temp_dir(), 'bkt');
        file_put_contents($src, (string) base64_decode(self::PNG));
        self::assertNull($labs->createSession($this->user, ['date' => '2026-12-02', 'time' => '08:30', 'laboratory' => 'Örnek Lab; Merkez', 'note' => '=1+1'], [
            ['test_id' => (string) $tsh, 'value' => '<0,2', 'unit' => 'mIU/L', 'ref_low' => '0,27', 'ref_high' => '4,2'],
        ], ['tmp' => $src, 'name' => 'sonuç.png', 'error' => UPLOAD_ERR_OK, 'uploaded' => false])['error']);
        self::assertNull($labs->addWeight($this->user, '2026-12-05', '08:00', '71,9', ''));
    }

    protected function tearDown(): void
    {
        if (isset($this->dir) && is_dir($this->dir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
            }
            rmdir($this->dir);
        }
    }

    private function labs(): LabService
    {
        return new LabService(
            new LabTestRepository($this->db), new LabRepository($this->db), new AttachmentRepository($this->db), new WeightRepository($this->db),
            new DosePlanRepository($this->db), new LabCatalog(), $this->files, self::NOW
        );
    }

    private function backups(): BackupService
    {
        return new BackupService($this->db, $this->files, self::NOW, $this->dir . '/backups');
    }

    private function rows(string $table): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM `$table` WHERE user_id = ?", [(int) $this->user['id']]);
    }

    public function testExportAndRestore(): void
    {
        $settings = new SettingsRepository($this->db);
        $uid = (int) $this->user['id'];
        $settings->set($uid, 'backup_password_enc', 'v1:private');
        $zipPath = $this->dir . '/full.zip';
        $res = $this->backups()->write($this->user, $zipPath);
        self::assertTrue($res['attachments']);

        $zip = new ZipArchive();
        self::assertTrue($zip->open($zipPath));
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        self::assertSame('BKtiroid', $manifest['app']);
        self::assertSame('0008_backup_log', $manifest['schema']);
        $data = json_decode((string) $zip->getFromName('data.json'), true);
        self::assertCount(3, $data['tables']['dose_logs']);
        self::assertArrayNotHasKey('user_id', $data['tables']['dose_logs'][0]);
        self::assertArrayNotHasKey('password_hash', $data['profile'], 'No login data.');
        self::assertArrayNotHasKey('email', $data['profile']);
        self::assertNotContains('backup_password_enc', array_column($data['tables']['settings'], 'key'));
        self::assertArrayNotHasKey('devices', $data['tables']);
        $stored = (string) $data['tables']['attachments'][0]['stored_name'];
        self::assertNotFalse($zip->getFromName('attachments/' . $stored));
        $zip->close();
        $planId = (int) $data['tables']['dose_plans'][0]['id'];

        // Change things after the backup.
        $this->db->execute('DELETE FROM dose_logs WHERE user_id = ? AND local_date = ?', [$uid, '2026-12-03']);
        self::assertNull($this->labs()->addWeight($this->user, '2026-12-08', '08:00', '70,0', ''));
        $settings->set($uid, 'reminder_time', '06:15');
        $this->db->execute("UPDATE users SET name = 'Değişti', theme = 'light', password_hash = 'hash-b' WHERE id = ?", [$uid]);
        $this->user = (array) (new UserRepository($this->db))->find($uid);

        $r = $this->backups()->restore($this->user, $zipPath);
        self::assertNull($r['error']);
        self::assertSame(3, $r['counts']['dose_logs']);
        self::assertSame(0, $r['skipped']);
        self::assertSame(3, $this->rows('dose_logs'));
        self::assertSame(1, $this->rows('weights'));
        self::assertSame('07:30', $settings->get($uid, 'reminder_time'));
        self::assertSame('v1:private', $settings->get($uid, 'backup_password_enc'), 'Installation secret kept.');
        $user = (new UserRepository($this->db))->find($uid);
        self::assertSame('Örnek Kişi', $user['name']);
        self::assertSame('auto', $user['theme']);
        self::assertSame('hash-b', $user['password_hash'], 'Login data untouched.');
        self::assertSame($planId, (int) $this->db->scalar('SELECT id FROM dose_plans WHERE user_id = ?', [$uid]), 'Ids kept, plan JSON stays valid.');

        $att = $this->db->first('SELECT * FROM attachments WHERE user_id = ?', [$uid]);
        self::assertNotSame($stored, $att['stored_name'], 'Documents are stored under a new name.');
        self::assertNotNull($this->files->path((string) $att['stored_name']));
        self::assertNull($this->files->path($stored), 'Old file removed.');
        self::assertSame('sonuç.png', $att['original_name']);

        // Safety backup before the restore.
        $safety = $this->backups()->safetyFiles($uid);
        self::assertCount(1, $safety);
        self::assertStringContainsString('-restore-', $safety[0]['name']);
        self::assertNotNull($this->backups()->safetyPath($uid, $safety[0]['name']));
        self::assertNull($this->backups()->safetyPath($uid, '../' . $safety[0]['name']));
        self::assertNull($this->backups()->safetyPath($uid + 1, $safety[0]['name']), 'Other user\'s file names do not match.');
    }

    public function testRestoreRejectsBadFiles(): void
    {
        $b = $this->backups();
        $bad = $this->dir . '/bad.zip';
        file_put_contents($bad, 'not a zip');
        self::assertSame('backup.error.invalid', $b->restore($this->user, $bad)['error']);

        $zip = new ZipArchive();
        $zip->open($this->dir . '/evil.zip', ZipArchive::CREATE);
        $zip->addFromString('manifest.json', '{}');
        $zip->addFromString('../../evil.php', '<?php');
        $zip->close();
        self::assertSame('backup.error.invalid', $b->restore($this->user, $this->dir . '/evil.zip')['error'], 'Unexpected entry names.');

        $full = $this->dir . '/full.zip';
        $b->write($this->user, $full);
        $zip->open($full);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $manifest['schema'] = '9999_future';
        $zip->addFromString('manifest.json', (string) json_encode($manifest));
        $zip->close();
        self::assertSame('backup.error.newer', $b->restore($this->user, $full)['error']);
        self::assertSame(3, $this->rows('dose_logs'), 'Nothing changed.');
        self::assertSame([], $b->safetyFiles((int) $this->user['id']), 'No safety copy for a rejected file.');
    }

    public function testEncryptedBackupRestore(): void
    {
        if (!BackupService::aesSupported()) {
            self::markTestSkipped('No AES support in this zip build.');
        }
        $path = $this->dir . '/enc.zip';
        $this->backups()->write($this->user, $path, 'gizli-sifre-1', ['report.pdf' => '%PDF-1.4 sample']);
        $zip = new ZipArchive();
        $zip->open($path);
        self::assertFalse($zip->getFromName('data.json'), 'Unreadable without the password.');
        $zip->close();

        self::assertSame('backup.error.password', $this->backups()->restore($this->user, $path)['error']);
        self::assertSame('backup.error.password', $this->backups()->restore($this->user, $path, 'yanlis')['error']);
        $r = $this->backups()->restore($this->user, $path, 'gizli-sifre-1');
        self::assertNull($r['error']);
        self::assertSame(1, $r['counts']['attachments']);
    }

    public function testSafetyBackupsArePruned(): void
    {
        $b = $this->backups();
        for ($i = 0; $i < BackupService::KEEP_SAFETY + 2; $i++) {
            self::assertNotNull($b->safety($this->user, 'update'));
        }
        self::assertCount(BackupService::KEEP_SAFETY, $b->safetyFiles((int) $this->user['id']));
        self::assertNotNull((new BackupLogRepository($this->db))->last((int) $this->user['id'], 'safety', 'ok'));
    }

    public function testCsv(): void
    {
        $files = (new CsvExport($this->db))->files($this->user);
        self::assertSame(['doz-kayitlari.csv', 'tahliller.csv', 'kilo.csv', 'tedarikler.csv'], array_keys($files));
        $doses = explode("\r\n", trim($files['doz-kayitlari.csv']));
        self::assertCount(4, $doses);
        self::assertSame("\xEF\xBB\xBFTarih;Saat;İlaç;Tablet (mcg);Adet;Toplam (mcg);Kaynak;Not", $doses[0]);
        self::assertStringStartsWith('01.12.2026;08:00;Euthyrox;100;1;100;', $doses[1]);
        $labs = explode("\r\n", trim($files['tahliller.csv']));
        self::assertStringContainsString('"Örnek Lab; Merkez"', $labs[1]);
        self::assertStringContainsString(';<0,2;mIU/L;0,27;4,2;', $labs[1]);
        self::assertStringEndsWith(';"\'=1+1"', $labs[1], 'Formula-like note neutralised.');
        self::assertStringContainsString('05.12.2026;08:00;71,9;', $files['kilo.csv']);
    }

    public function testMonthlyBackup(): void
    {
        $sent = [];
        $send = function (string $to, string $subject, string $body, array $files) use (&$sent): void {
            $path = (string) reset($files);
            $sent[] = ['to' => $to, 'subject' => $subject, 'name' => (string) key($files), 'size' => filesize($path)];
        };
        $secrets = new Secrets('integration-test-key-0123456789');
        $monthly = fn (string $now, ?callable $s = null, bool $aes = true): MonthlyBackup => new MonthlyBackup(
            $this->db, new BackupService($this->db, $this->files, $now, $this->dir . '/backups'), $secrets, $s ?? $send, $now, $aes
        );
        $m = $monthly(self::NOW);
        self::assertSame('2026-11', $m->month($this->user));
        self::assertSame('skipped', $m->run($this->user), 'Disabled by default.');
        $m->setEnabled($this->user, true);
        self::assertSame('skipped', $m->run($this->user), 'No password yet.');
        self::assertSame('backup.error.no_password', $m->run($this->user, true));
        self::assertSame('backup.error.password_short', $m->setPassword($this->user, 'kisa', 'kisa'));
        self::assertSame('backup.error.password_mismatch', $m->setPassword($this->user, 'uzun-sifre-1', 'uzun-sifre-2'));
        self::assertNull($m->setPassword($this->user, 'uzun-sifre-1', 'uzun-sifre-1'));
        $stored = (string) (new SettingsRepository($this->db))->get((int) $this->user['id'], 'backup_password_enc');
        self::assertStringNotContainsString('uzun-sifre-1', $stored, 'Never stored in plain text.');
        self::assertSame('skipped', $monthly(self::NOW, null, false)->run($this->user), 'Without AES nothing is sent.');
        self::assertSame('backup.error.no_aes', $monthly(self::NOW, null, false)->run($this->user, true));
        self::assertSame([], $sent);

        if (!BackupService::aesSupported()) {
            self::markTestSkipped('No AES support in this zip build.');
        }
        self::assertSame('sent', $m->run($this->user));
        self::assertCount(1, $sent);
        self::assertSame('ornek@example.com', $sent[0]['to']);
        self::assertSame('BKtiroid yedeği · Kasım 2026', $sent[0]['subject']);
        self::assertSame('BKtiroid-2026-11.zip', $sent[0]['name']);
        self::assertSame('skipped', $m->run($this->user), 'Once per month.');
        self::assertTrue($m->status($this->user)['has_password']);

        // A failed send waits 24 hours before the next try.
        $fail = static function (): void {
            throw new \RuntimeException('smtp down for ornek@example.com');
        };
        self::assertSame('backup.error.send', $monthly('2027-01-01 06:00:00', $fail)->run($this->user));
        self::assertSame('skipped', $monthly('2027-01-01 20:00:00')->run($this->user));
        self::assertSame('sent', $monthly('2027-01-02 07:00:00')->run($this->user));
        self::assertCount(2, $sent);
        self::assertSame('BKtiroid-2026-12.zip', $sent[1]['name']);

        $m->clearPassword($this->user);
        self::assertFalse($m->status($this->user)['has_password']);
    }
}
