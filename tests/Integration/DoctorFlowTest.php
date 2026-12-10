<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\AttachmentRepository;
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
use App\Services\DoctorService;
use App\Services\DoseService;
use App\Services\LabCatalog;
use App\Services\LabService;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Services\ReportPdf;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Doctor view, PDF report and share links (F27–F29) against a real database.
 * Sample data only. Clock: 2026-12-09 10:00 in Istanbul.
 */
final class DoctorFlowTest extends TestCase
{
    private const NOW = '2026-12-09 07:00:00';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $users = new UserRepository($this->db);
        $id = $users->create([
            'name' => 'Örnek Kişi', 'email' => 'ornek@example.com', 'password_hash' => 'x', 'pin_hash' => 'x',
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
        $meds->toggleStrength($this->user, $ids[50]);
        self::assertNull($meds->savePlan($this->user, 'daily', ['all' => [$ids[100] => 1]], '2026-11-01', null));
        $meds2 = new MedicationService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new SettingsRepository($this->db),
            new MedicationCatalog(), new ChangeEventRepository($this->db), '2026-12-01 05:00:00'
        );
        self::assertNull($meds2->savePlan($this->user, 'daily', ['all' => [$ids[100] => 1, $ids[50] => 1]], '2026-12-01', 'Ornek not'));

        // Doses on 2026-12-01..08 except the 5th and 6th; tracking started 2026-11-01 in the setting.
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-07', '2026-12-08'] as $date) {
            $doses = new DoseService(
                new MedicationRepository($this->db), new DosePlanRepository($this->db), new DoseLogRepository($this->db),
                new SettingsRepository($this->db), $date . ' 05:00:00'
            );
            $doses->takeAll($this->user);
        }

        $labs = new LabService(
            new LabTestRepository($this->db), new LabRepository($this->db), new AttachmentRepository($this->db), new WeightRepository($this->db),
            new DosePlanRepository($this->db), new LabCatalog(), new AttachmentStore(sys_get_temp_dir()), self::NOW
        );
        $tsh = 0;
        foreach ($labs->tests($this->user) as $t) {
            $tsh = $t['code'] === 'TSH' ? $t['id'] : $tsh;
        }
        foreach ([['2026-09-01', '1,2'], ['2026-12-02', '4,8']] as [$date, $value]) {
            self::assertNull($labs->createSession($this->user, ['date' => $date, 'time' => '08:30', 'laboratory' => '', 'note' => ''], [
                ['test_id' => (string) $tsh, 'value' => $value, 'unit' => 'mIU/L', 'ref_low' => '0,27', 'ref_high' => '4,2'],
            ], null)['error']);
        }
        self::assertNull($labs->addWeight($this->user, '2026-11-15', '08:00', '72,5', ''));
        self::assertNull($labs->addWeight($this->user, '2026-12-05', '08:00', '71,9', ''));
    }

    private function doctor(string $utc = self::NOW): DoctorService
    {
        return new DoctorService($this->db, $utc);
    }

    public function testDoctorPage(): void
    {
        $d = $this->doctor()->page($this->user, DoctorService::period('30'));
        self::assertSame(['days' => 30, 'from' => '2026-11-10', 'to' => '2026-12-09'], $d['period']);
        self::assertSame(DoctorService::DEFAULT_PERIOD, DoctorService::period('999'));
        self::assertSame('Euthyrox', $d['medication']['name']);
        self::assertSame('2026-12-01', $d['since']);
        self::assertSame(8, $d['since_days']);
        self::assertCount(2, $d['events'], 'Start + one dose change.');
        self::assertSame(6, $d['stats']['taken']);
        self::assertGreaterThanOrEqual(2, $d['stats']['skipped']);
        self::assertCount(1, $d['labs']);
        self::assertTrue($d['labs'][0]['last']['out']);
        self::assertCount(2, $d['labs'][0]['chart']['points']);
        self::assertSame(71.9, $d['weight']['last']['kg']);
    }

    public function testReport(): void
    {
        $doctor = $this->doctor();
        self::assertSame('doctor.error.range', $doctor->reportRange($this->user, '2026-12-05', '2026-12-01'));
        self::assertSame('doctor.error.range', $doctor->reportRange($this->user, '2026-12-01', '2026-12-10'), 'No future end.');
        self::assertSame('doctor.error.range_long', $doctor->reportRange($this->user, '2025-01-01', '2026-12-09'));
        self::assertSame(['2026-11-25', '2026-12-09'], $doctor->reportRange($this->user, '2026-11-25', '2026-12-09'));

        $r = $doctor->report($this->user, '2026-11-25', '2026-12-09');
        self::assertSame('Örnek Kişi', $r['name']);
        self::assertCount(15, $r['days']);
        self::assertSame('2026-12-09', array_key_first($r['days']), 'Newest first.');
        self::assertCount(1, $r['labs']);
        self::assertCount(1, $r['labs'][0]['rows'], 'Only results inside the range.');
        self::assertCount(1, $r['weight']['rows']);

        $pdf = (new ReportPdf())->render($r);
        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertGreaterThan(5000, strlen($pdf));
    }

    public function testShareLinks(): void
    {
        $doctor = $this->doctor();
        self::assertNull($doctor->createShare($this->user, 3));
        $token = (string) $doctor->createShare($this->user, 7);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{32}$/', $token, '192-bit token.');
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM share_links WHERE token_hash = ?', [$token]), 'Only the hash is stored.');

        self::assertSame('ok', $doctor->resolveShare($token, true)['status']);
        self::assertSame('ok', $doctor->resolveShare($token, true)['status']);
        self::assertSame('ok', $doctor->resolveShare($token, false)['status']);
        $shares = $doctor->shares($this->user);
        self::assertCount(1, $shares);
        self::assertSame(2, (int) $shares[0]['open_count'], 'Document requests do not count as opens.');
        self::assertSame('2026-12-16 10:00', $shares[0]['expires_local']->format('Y-m-d H:i'));

        self::assertSame('missing', $doctor->resolveShare(($token[0] === 'x' ? 'y' : 'x') . substr($token, 1), true)['status']);
        self::assertSame('missing', $doctor->resolveShare('../../etc', true)['status']);
        self::assertSame('gone', $this->doctor('2026-12-16 07:00:01')->resolveShare($token, true)['status'], 'Expired after 7 days.');
        self::assertSame([], $this->doctor('2026-12-16 07:00:01')->shares($this->user));

        self::assertTrue($doctor->revokeShare($this->user, (int) $shares[0]['id']));
        self::assertFalse($doctor->revokeShare($this->user, (int) $shares[0]['id']));
        self::assertSame('gone', $doctor->resolveShare($token, true)['status']);
        self::assertSame([], $doctor->shares($this->user));
    }
}
