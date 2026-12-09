<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\InventoryRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\PrescriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\SupplyRepository;
use App\Repositories\UserRepository;
use App\Services\DoseService;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Services\SupplyService;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Stock, supplies and prescription (F24–F26) against a real database. Sample data only.
 * Clock: 2026-12-09 (Wednesday) 07:34 in Istanbul.
 */
final class SupplyFlowTest extends TestCase
{
    private const NOW = '2026-12-09 04:34:00';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private int $uid;
    /** @var array<int, int> ug => strength id */
    private array $ids = [];

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $users = new UserRepository($this->db);
        $this->uid = $users->create([
            'name' => null, 'email' => 'ornek@example.com', 'password_hash' => 'x', 'pin_hash' => 'x',
            'locale' => 'tr', 'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $users->find($this->uid);
        $meds = new MedicationService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new SettingsRepository($this->db),
            new MedicationCatalog(), new ChangeEventRepository($this->db), self::NOW
        );
        $medId = $meds->choose($this->user, 'euthyrox', null, null, '2026-12-01');
        self::assertIsInt($medId);
        foreach ((new MedicationRepository($this->db))->strengths($medId) as $s) {
            $this->ids[(int) $s['strength_ug']] = (int) $s['id'];
        }
        $meds->toggleStrength($this->user, $this->ids[150]);
        $meds->toggleStrength($this->user, $this->ids[50]);
        // Weekly plan: 150 every day, + 50 Mon–Fri.
        $q = [];
        foreach (range(1, 7) as $d) {
            $q[(string) $d] = $d <= 5 ? [$this->ids[150] => 1, $this->ids[50] => 1] : [$this->ids[150] => 1];
        }
        self::assertNull($meds->savePlan($this->user, 'weekly', $q, '2026-12-01', null));
    }

    private function supply(): SupplyService
    {
        return new SupplyService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new InventoryRepository($this->db),
            new SupplyRepository($this->db), new PrescriptionRepository($this->db), new SettingsRepository($this->db), self::NOW
        );
    }

    private function doses(): DoseService
    {
        return new DoseService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new DoseLogRepository($this->db),
            new SettingsRepository($this->db), self::NOW, new InventoryRepository($this->db)
        );
    }

    /** @return array<int, array<string, mixed>> ug => item */
    private function items(): array
    {
        $out = [];
        foreach ($this->supply()->overview($this->user)['items'] as $item) {
            $out[$item['ug']] = $item;
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function supplyInput(int $ug, string $qty, array $extra = []): array
    {
        return $extra + [
            'strength_id' => $this->ids[$ug], 'quantity' => $qty, 'date' => '2026-12-09', 'time' => '07:00',
            'pharmacy' => 'Ornek Eczanesi', 'price' => '84,90', 'currency' => 'TRY', 'note' => '',
        ];
    }

    public function testStockFollowsDosesAndSupplies(): void
    {
        $items = $this->items();
        self::assertEqualsCanonicalizing([50, 150], array_keys($items), 'Only the enabled tablets are listed.');
        self::assertNull($items[150]['count']);
        self::assertFalse($items[150]['known']);

        self::assertNull($this->supply()->setStock($this->user, [
            $this->ids[150] => ['count' => '12', 'warn_limit' => '10'],
            $this->ids[50] => ['count' => '', 'warn_limit' => '10'],
        ]));
        $items = $this->items();
        self::assertSame(12, $items[150]['count']);
        self::assertSame(12, $items[150]['days'], '150 is used every day.');
        self::assertNull($items[50]['count'], 'An empty row is left unchanged.');

        // Logging takes tablets out; undo and delete put them back (§8.8).
        self::assertSame(2, $this->doses()->takeAll($this->user));
        self::assertSame(11, $this->items()[150]['count']);
        self::assertNull($this->items()[50]['count'], 'Never counted: unknown.');
        self::assertTrue($this->doses()->undoLast($this->user));
        self::assertTrue($this->doses()->undoLast($this->user));
        self::assertSame(12, $this->items()[150]['count']);
        self::assertNull($this->items()[50]['count'], 'Taken and undone, still never counted.');

        // Supplies add to stock; deleting one takes it back out.
        self::assertNull($this->supply()->addSupply($this->user, $this->supplyInput(50, '50')));
        self::assertSame(50, $this->items()[50]['count']);
        self::assertSame(70, $this->items()[50]['days'], '50 is used 5 of 7 days: 50 / (5/7) = 70.');
        $list = $this->supply()->overview($this->user)['supplies'];
        self::assertSame('84.90', (string) $list[0]['price']);
        self::assertSame('07:00', $list[0]['local_time']);
        self::assertSame(['Ornek Eczanesi'], $this->supply()->pharmacies($this->uid));
        self::assertTrue($this->doses()->takeAll($this->user) === 2);
        self::assertSame(49, $this->items()[50]['count']);
        self::assertTrue($this->supply()->deleteSupply($this->user, (int) $list[0]['id']));
        self::assertNull($this->items()[50]['count'], 'Without the supply the 50s were never counted again.');

        // A counted box that runs below zero is shown as unknown too.
        $this->supply()->setStock($this->user, [$this->ids[150] => ['count' => '0', 'warn_limit' => '10']]);
        self::assertSame('ok', $this->doses()->take($this->user, $this->ids[150], true)['status']);
        self::assertFalse($this->items()[150]['known']);
        self::assertNull($this->items()[150]['days']);
        self::assertFalse($this->supply()->deleteSupply($this->user, (int) $list[0]['id']));
    }

    public function testSupplyValidation(): void
    {
        $s = $this->supply();
        self::assertSame('supply.error.strength', $s->addSupply($this->user, $this->supplyInput(150, '5', ['strength_id' => 999999])));
        self::assertSame('supply.error.quantity', $s->addSupply($this->user, $this->supplyInput(150, '0')));
        self::assertSame('supply.error.quantity', $s->addSupply($this->user, $this->supplyInput(150, '1001')));
        self::assertSame('supply.error.date', $s->addSupply($this->user, $this->supplyInput(150, '5', ['time' => '08:00'])), 'Future time today.');
        self::assertSame('supply.error.date', $s->addSupply($this->user, $this->supplyInput(150, '5', ['date' => '2026-02-30'])));
        self::assertSame('supply.error.price', $s->addSupply($this->user, $this->supplyInput(150, '5', ['price' => '12,3,4'])));
        self::assertSame('supply.error.price', $s->addSupply($this->user, $this->supplyInput(150, '5', ['currency' => 'XYZ'])));
        self::assertSame('supply.error.text', $s->addSupply($this->user, $this->supplyInput(150, '5', ['note' => str_repeat('x', 256)])));
        self::assertNull($s->addSupply($this->user, $this->supplyInput(150, '5', ['price' => '', 'pharmacy' => '', 'currency' => 'EUR'])));
        self::assertSame('EUR', $s->lastCurrency($this->uid));
        self::assertSame([], $s->pharmacies($this->uid));
        self::assertSame('supply.error.stock', $s->setStock($this->user, [$this->ids[150] => ['count' => '-1', 'warn_limit' => '10']]));
        self::assertSame('supply.error.stock', $s->setStock($this->user, [$this->ids[150] => ['count' => '5', 'warn_limit' => '']]));
    }

    public function testWarnings(): void
    {
        $s = $this->supply();
        self::assertSame([], $s->warnings($this->user));

        $s->setStock($this->user, [$this->ids[150] => ['count' => '8', 'warn_limit' => '10'], $this->ids[50] => ['count' => '40', 'warn_limit' => '10']]);
        $w = $s->warnings($this->user);
        self::assertCount(1, $w);
        self::assertSame('stock', $w[0]['type']);
        self::assertSame(150, $w[0]['ug']);
        self::assertSame(8, $w[0]['days']);

        // Prescription: warn 30 days before the end (default), on the last day and after.
        self::assertNull($s->savePrescription($this->user, null, '2026-03-01', '2027-03-01', 'R-0001', '', '30'));
        self::assertCount(1, $s->warnings($this->user), '82 days left: no warning yet.');
        $rx = $s->overview($this->user)['prescription'];
        self::assertSame(82, $rx['days_left']);
        self::assertFalse($rx['warn']);
        self::assertNull($s->savePrescription($this->user, (int) $rx['id'], '2026-03-01', '2027-01-08', 'R-0001', '', '30'));
        $w = $s->warnings($this->user);
        self::assertSame('prescription', $w[1]['type']);
        self::assertSame(30, $w[1]['days_left']);
        self::assertNull($s->savePrescription($this->user, (int) $rx['id'], '2026-03-01', '2026-12-01', '', '', '0'));
        self::assertSame(-8, $s->warnings($this->user)[1]['days_left']);
        self::assertSame(0, $s->warnDays($this->uid));

        // A renewed report becomes the current one.
        self::assertNull($s->savePrescription($this->user, null, '2026-12-01', '2027-12-01', '', '', '30'));
        self::assertSame('2027-12-01', (string) $s->overview($this->user)['prescription']['ends_on']);
        self::assertCount(1, $s->warnings($this->user));
    }

    public function testPrescriptionValidation(): void
    {
        $s = $this->supply();
        self::assertSame('supply.error.prescription_dates', $s->savePrescription($this->user, null, '2027-01-01', '2026-01-01', '', '', '30'));
        self::assertSame('supply.error.prescription_dates', $s->savePrescription($this->user, null, '2026-01-01', '', '', '', '30'));
        self::assertSame('supply.error.warn_days', $s->savePrescription($this->user, null, '2026-01-01', '2027-01-01', '', '', '400'));
        self::assertSame('supply.error.prescription', $s->savePrescription($this->user, 999999, '2026-01-01', '2027-01-01', '', '', '30'));
        self::assertSame('supply.error.text', $s->savePrescription($this->user, null, '2026-01-01', '2027-01-01', str_repeat('9', 65), '', '30'));
    }
}
