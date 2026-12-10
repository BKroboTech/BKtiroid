<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\AttachmentRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\LabRepository;
use App\Repositories\LabTestRepository;
use App\Repositories\UserRepository;
use App\Repositories\WeightRepository;
use App\Services\AttachmentStore;
use App\Services\LabCatalog;
use App\Services\LabService;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Lab sessions, results, documents and weight (F14–F19) against a real database.
 * Sample data only. Clock: 2026-12-09 07:34 in Istanbul.
 */
final class LabFlowTest extends TestCase
{
    private const NOW = '2026-12-09 04:34:00';
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private string $dir;

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $users = new UserRepository($this->db);
        $id = $users->create([
            'name' => null, 'email' => 'ornek@example.com', 'password_hash' => 'x', 'pin_hash' => 'x',
            'locale' => 'tr', 'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $users->find($id);
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bkt-lab-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (!isset($this->dir)) {
            return; // skipped before setUp finished (no test database)
        }
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            unlink($f);
        }
        @rmdir($this->dir);
    }

    private function labs(): LabService
    {
        return new LabService(
            new LabTestRepository($this->db), new LabRepository($this->db), new AttachmentRepository($this->db),
            new WeightRepository($this->db), new DosePlanRepository($this->db), new LabCatalog(), new AttachmentStore($this->dir), self::NOW
        );
    }

    /** @return array<string, int> code => test id */
    private function ids(): array
    {
        $out = [];
        foreach ($this->labs()->tests($this->user) as $t) {
            if ($t['code'] !== null) {
                $out[$t['code']] = $t['id'];
            }
        }

        return $out;
    }

    /** @return array{test_id: string, value: string, unit: string, ref_low: string, ref_high: string} */
    private static function row(int $testId, string $value, string $unit = '', string $low = '', string $high = ''): array
    {
        return ['test_id' => (string) $testId, 'value' => $value, 'unit' => $unit, 'ref_low' => $low, 'ref_high' => $high];
    }

    /** @return array{date: string, time: string, laboratory: string, note: string} */
    private static function meta(string $date, string $time = '08:45'): array
    {
        return ['date' => $date, 'time' => $time, 'laboratory' => 'Ornek Lab', 'note' => ''];
    }

    public function testSessionsResultsAndChart(): void
    {
        $ids = $this->ids();
        self::assertCount(8, $ids, 'Catalog tests are created on first use.');
        $labs = $this->labs();

        $r = $labs->createSession($this->user, self::meta('2026-03-01'), [
            self::row($ids['TSH'], '1,2', 'mIU/L', '0,27', '4,2'),
            self::row($ids['FT4'], '16,7', 'pmol/L', '12', '22'),
            self::row($ids['TG'], '<0,2', 'ng/mL'),
            self::row($ids['CA'], ''), // empty row skipped
        ], null);
        self::assertNull($r['error']);
        $r2 = $labs->createSession($this->user, self::meta('2026-11-12'), [self::row($ids['TSH'], '4,8', 'µIU/mL', '0,27', '4,2')], null);
        self::assertNull($r2['error']);

        $session = $labs->session($this->user, (int) $r['session_id']);
        self::assertCount(3, $session['results']);
        $ft4 = $session['results'][1];
        self::assertSame('pmol/L', $ft4['unit'], 'Original unit is kept.');
        self::assertEqualsWithDelta(1.2976, $ft4['normalized'], 0.0001);
        self::assertSame('< 0,2', $session['results'][2]['display']);

        // FT4's remembered range is stored in the preferred unit (ng/dL).
        $tests = $labs->tests($this->user);
        self::assertEqualsWithDelta(0.9324, $tests[$ids['FT4']]['ref_low'], 0.0001);

        $page = $labs->page($this->user, (string) $ids['TSH']);
        self::assertSame($ids['TSH'], $page['selected']['id']);
        self::assertCount(2, $page['series']['chart']['points']);
        self::assertTrue($page['series']['last']['out'], '4,8 > 4,2');
        self::assertSame('4,8', $page['series']['last']['display']);
        self::assertNotNull($page['series']['chart']['band']);
        self::assertCount(3, $page['latest']);
        self::assertCount(2, $page['sessions']);

        // Default selection: first visible test with data.
        self::assertSame($ids['TSH'], $labs->page($this->user, null)['selected']['id']);
        // Hidden tests leave the chips and the latest list.
        self::assertTrue($labs->toggleTest($this->user, $ids['TG']));
        self::assertCount(2, $labs->page($this->user, null)['latest']);
        self::assertCount(7, $labs->page($this->user, null)['tests']);

        // Deleting a result and a session.
        self::assertSame((int) $r['session_id'], $labs->deleteResult($this->user, $ft4['id']));
        self::assertTrue($labs->deleteSession($this->user, (int) $r2['session_id']));
        self::assertCount(1, $labs->page($this->user, (string) $ids['TSH'])['series']['chart']['points']);
    }

    public function testValidation(): void
    {
        $ids = $this->ids();
        $labs = $this->labs();
        $e = static fn (array $res): ?string => $res['error'];
        self::assertSame('lab.error.empty', $e($labs->createSession($this->user, self::meta('2026-12-01'), [self::row($ids['TSH'], '')], null)));
        self::assertSame('lab.error.date', $e($labs->createSession($this->user, self::meta('2026-12-09', '09:00'), [self::row($ids['TSH'], '1')], null)));
        self::assertSame('lab.error.value', $e($labs->createSession($this->user, self::meta('2026-12-01'), [self::row($ids['TSH'], 'yüksek')], null)));
        self::assertSame('lab.error.unit', $e($labs->createSession($this->user, self::meta('2026-12-01'), [self::row($ids['TSH'], '1', 'mg/dL')], null)));
        self::assertSame('lab.error.range', $e($labs->createSession($this->user, self::meta('2026-12-01'), [self::row($ids['TSH'], '1', '', '5', '1')], null)));
        self::assertSame('lab.error.test', $e($labs->createSession($this->user, self::meta('2026-12-01'), [self::row(999999, '1')], null)));
        self::assertSame([], $labs->page($this->user, null)['sessions'], 'Nothing was saved.');
    }

    public function testDocumentsAndCustomTests(): void
    {
        $labs = $this->labs();
        $src = tempnam(sys_get_temp_dir(), 'bkt');
        file_put_contents($src, (string) base64_decode(self::PNG));
        $res = $labs->createSession($this->user, self::meta('2026-12-01'), [], ['tmp' => $src, 'name' => 'sonuc.png', 'error' => UPLOAD_ERR_OK, 'uploaded' => false]);
        self::assertNull($res['error'], 'A session with only a document is allowed.');
        $sid = (int) $res['session_id'];
        $session = $labs->session($this->user, $sid);
        self::assertCount(1, $session['attachments']);
        $att = $session['attachments'][0];
        $file = $labs->attachmentFile($this->user, (int) $att['id']);
        self::assertNotNull($file);
        self::assertFileExists($file['path']);
        self::assertCount(1, $labs->page($this->user, null)['documents']);

        $bad = tempnam(sys_get_temp_dir(), 'bkt');
        file_put_contents($bad, '<html></html>');
        self::assertSame('lab.error.file_type', $labs->addAttachment($this->user, $sid, ['tmp' => $bad, 'name' => 'x.pdf', 'error' => UPLOAD_ERR_OK, 'uploaded' => false]));
        @unlink($bad);

        // Deleting the session removes its files from disk.
        self::assertTrue($labs->deleteSession($this->user, $sid));
        self::assertFileDoesNotExist($file['path']);
        @unlink($src);

        // Custom test with a single unit.
        self::assertSame('lab.error.test_name', $labs->addCustomTest($this->user, '', 'mg/dL', '', ''));
        self::assertSame('lab.error.range', $labs->addCustomTest($this->user, 'Ornek test', 'mg/dL', '9', '1'));
        self::assertNull($labs->addCustomTest($this->user, 'Ornek test', 'mg/dL', '1', '9'));
        $custom = array_values(array_filter($labs->tests($this->user), static fn ($t) => $t['custom']))[0];
        self::assertSame(['mg/dL'], array_keys($custom['units']));
        self::assertNull($labs->createSession($this->user, self::meta('2026-12-02'), [self::row($custom['id'], '12', 'mg/dL', '1', '9')], null)['error']);
        self::assertTrue($labs->page($this->user, (string) $custom['id'])['series']['last']['out']);
    }

    public function testWeight(): void
    {
        $labs = $this->labs();
        self::assertNull($labs->addWeight($this->user, '2026-11-01', '08:00', '72,5', ''));
        self::assertNull($labs->addWeight($this->user, '2026-12-01', '08:00', '71.8', 'Ornek not'));
        self::assertSame('weight.error.kg', $labs->addWeight($this->user, '2026-12-01', '08:00', '7', ''));
        self::assertSame('lab.error.date', $labs->addWeight($this->user, '2026-12-10', '08:00', '70', ''));
        $page = $labs->page($this->user, 'weight');
        self::assertTrue($page['weight']);
        self::assertNull($page['selected']);
        self::assertSame(71.8, $page['series']['last']['kg']);
        self::assertCount(2, $page['series']['chart']['points']);
        self::assertTrue($labs->deleteWeight($this->user, $page['series']['rows'][0]['id']));
        self::assertCount(1, $labs->page($this->user, 'weight')['series']['rows']);
    }
}
