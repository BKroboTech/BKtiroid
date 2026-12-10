<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\DoseRules;
use App\Services\DoseService;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Medication setup and the Today screen against a real database (sample data only).
 * Clock: 2026-12-09 04:34 UTC = 07:34 in Istanbul.
 */
final class TodayFlowTest extends TestCase
{
    private const NOW = '2026-12-09 04:34:00';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private MedicationRepository $medications;
    private DoseLogRepository $logs;

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $users = new UserRepository($this->db);
        $id = $users->create([
            'name' => null,
            'email' => 'ornek@example.com',
            'password_hash' => 'x',
            'pin_hash' => 'x',
            'locale' => 'tr',
            'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $users->find($id);
        $this->medications = new MedicationRepository($this->db);
        $this->logs = new DoseLogRepository($this->db);
    }

    private function meds(string $now = self::NOW): MedicationService
    {
        return new MedicationService($this->medications, new DosePlanRepository($this->db), new SettingsRepository($this->db), new MedicationCatalog(), new ChangeEventRepository($this->db), $now);
    }

    private function doses(string $now = self::NOW): DoseService
    {
        return new DoseService($this->medications, new DosePlanRepository($this->db), $this->logs, new SettingsRepository($this->db), $now);
    }

    /** Euthyrox with 150 + 50 enabled and a 200 mcg daily plan. @return array<int, int> ug => strength id */
    private function setUpEuthyrox200(): array
    {
        $medId = $this->meds()->choose($this->user, 'euthyrox', null, null, '2026-11-14');
        self::assertIsInt($medId);
        $ids = [];
        foreach ($this->medications->strengths($medId) as $s) {
            $ids[(int) $s['strength_ug']] = (int) $s['id'];
        }
        self::assertNull($this->meds()->toggleStrength($this->user, $ids[150]));
        self::assertNull($this->meds()->toggleStrength($this->user, $ids[50]));
        self::assertNull($this->meds()->savePlan($this->user, 'daily', ['all' => [$ids[150] => 1, $ids[50] => 1]], '2026-12-09', null));

        return $ids;
    }

    public function testSetupStepsAreReportedInOrder(): void
    {
        self::assertSame('medication', $this->doses()->today($this->user)['setup']);
        $medId = $this->meds()->choose($this->user, 'euthyrox', null, null, '2026-12-09');
        self::assertSame('strengths', $this->doses()->today($this->user)['setup']);
        $first = $this->medications->strengths((int) $medId)[0];
        $this->meds()->toggleStrength($this->user, (int) $first['id']);
        self::assertSame('plan', $this->doses()->today($this->user)['setup']);
        self::assertSame('medication.error.plan_empty', $this->meds()->savePlan($this->user, 'daily', [], '2026-12-09', null));
    }

    public function testChooseValidatesInput(): void
    {
        self::assertSame('medication.error.choose', $this->meds()->choose($this->user, 'nope', null, null, '2026-12-09'));
        self::assertSame('medication.error.start_date', $this->meds()->choose($this->user, 'euthyrox', null, null, '2026-12-10'));
        self::assertSame('medication.error.name', $this->meds()->choose($this->user, null, '  ', [50], '2026-12-09'));
        self::assertSame('medication.error.strengths', $this->meds()->choose($this->user, null, 'Ornek', null, '2026-12-09'));
        $id = $this->meds()->choose($this->user, null, 'Ornek İlaç', [88, 112], '2026-12-09');
        self::assertIsInt($id);
        self::assertSame([88, 112], array_map(static fn ($s) => (int) $s['strength_ug'], $this->medications->strengths($id)));
        self::assertSame('2026-12-09', (new SettingsRepository($this->db))->get((int) $this->user['id'], DoseService::TRACKING_START_KEY));
    }

    public function testTakeEachTabletThenUndo(): void
    {
        $ids = $this->setUpEuthyrox200();
        $state = $this->doses()->today($this->user);
        self::assertNull($state['setup']);
        self::assertSame(200, $state['target_ug']);
        self::assertSame(DoseRules::CARD_NOT_TAKEN, $state['card']);
        self::assertSame(2, $state['planned_count']);

        self::assertSame('ok', $this->doses()->take($this->user, $ids[150], false)['status']);
        $state = $this->doses()->today($this->user);
        self::assertSame(DoseRules::CARD_PARTIAL, $state['card']);
        self::assertSame(1, $state['taken_planned']);
        self::assertSame('07:34', $state['rows'][0]['time']);

        self::assertSame('ok', $this->doses()->take($this->user, $ids[50], false)['status']);
        $state = $this->doses()->today($this->user);
        self::assertSame(DoseRules::CARD_DONE, $state['card']);
        self::assertSame(200, $state['total_ug']);
        self::assertSame('2026-12-09', (string) $this->logs->forDate((int) $this->user['id'], '2026-12-09')[0]['local_date']);

        self::assertTrue($this->doses()->undoLast($this->user));
        $state = $this->doses()->today($this->user);
        self::assertSame(150, $state['total_ug']);
        self::assertFalse($state['rows'][1]['taken']);
    }

    public function testDoubleDoseNeedsConfirmation(): void
    {
        $ids = $this->setUpEuthyrox200();
        $this->doses()->takeAll($this->user);

        $result = $this->doses()->take($this->user, $ids[150], false);
        self::assertSame('confirm', $result['status']);
        self::assertSame(['duplicate', 'over_target'], $result['reasons']);
        self::assertSame('07:34', $result['last_time']);
        self::assertSame(350, $result['new_total']);
        self::assertSame(200, $this->doses()->today($this->user)['total_ug'], 'Nothing is saved without confirmation.');

        self::assertSame('ok', $this->doses()->take($this->user, $ids[150], true)['status']);
        $state = $this->doses()->today($this->user);
        self::assertSame(DoseRules::CARD_OVER, $state['card']);
        self::assertCount(1, $state['extra']);
    }

    public function testTakeAllOnlyAddsMissingTablets(): void
    {
        $ids = $this->setUpEuthyrox200();
        $this->doses()->take($this->user, $ids[150], false);
        self::assertSame(1, $this->doses()->takeAll($this->user));
        self::assertSame(0, $this->doses()->takeAll($this->user));
        self::assertSame(200, $this->doses()->today($this->user)['total_ug']);
    }

    public function testStrengthOfAnotherOrDisabledMedicationIsRejected(): void
    {
        $ids = $this->setUpEuthyrox200();
        self::assertSame('invalid', $this->doses()->take($this->user, 999999, false)['status']);
        // Switching brand ends the old medication; its strengths can no longer be logged.
        $this->meds()->choose($this->user, 'levotiron', null, null, '2026-12-09');
        self::assertSame('invalid', $this->doses()->take($this->user, $ids[150], false)['status']);
        $state = $this->doses()->today($this->user);
        self::assertSame('plan', $state['setup'], 'A new medication needs a new daily dose.');
        // 50 and 150 were enabled before and also exist for Levotiron, so they stay enabled (as new strength rows).
        self::assertSame([50, 150], array_map(static fn ($s) => (int) $s['strength_ug'], $state['strengths']));
        self::assertNotContains($ids[150], array_map(static fn ($s) => (int) $s['id'], $state['strengths']));
    }

    public function testStrengthInPlanCannotBeDisabled(): void
    {
        $ids = $this->setUpEuthyrox200();
        self::assertSame('medication.error.in_plan', $this->meds()->toggleStrength($this->user, $ids[150]));
        self::assertNull($this->meds()->toggleStrength($this->user, $ids[100]));
        self::assertNull($this->meds()->addCustomStrength($this->user, '88'));
        self::assertSame('medication.error.custom_strength', $this->meds()->addCustomStrength($this->user, '88, 100'));
    }

    public function testDeleteAndEditTimeRespectWindowAndClock(): void
    {
        $ids = $this->setUpEuthyrox200();
        $uid = (int) $this->user['id'];
        $old = $this->logs->add($uid, null, $ids[150], 150, 1, '2026-12-01', '2026-12-01 04:00:00', 'tap');
        self::assertNull($this->doses()->delete($this->user, $old), 'Outside the 7-day window.');

        $this->doses()->take($this->user, $ids[150], false);
        $todayId = (int) $this->logs->forDate($uid, '2026-12-09')[0]['id'];
        self::assertFalse($this->doses()->updateTimes($this->user, [$todayId => '08:00']), 'Future time is rejected.');
        self::assertFalse($this->doses()->updateTimes($this->user, [$old => '07:00']), 'Another day\'s entry is rejected.');
        self::assertTrue($this->doses()->updateTimes($this->user, [$todayId => '07:00']));
        $row = $this->logs->find($uid, $todayId);
        self::assertSame('2026-12-09 04:00:00', (string) $row['taken_at']);
        self::assertSame('edit', (string) $row['source']);
        self::assertSame('2026-12-09', $this->doses()->delete($this->user, $todayId));
    }

    public function testStreakAndLocalDayBoundary(): void
    {
        $ids = $this->setUpEuthyrox200();
        $settings = new SettingsRepository($this->db);
        $uid = (int) $this->user['id'];
        $settings->set($uid, DoseService::TRACKING_START_KEY, '2026-12-01');
        foreach (['2026-12-06', '2026-12-07', '2026-12-08'] as $d) {
            $this->logs->add($uid, null, $ids[150], 150, 1, $d, $d . ' 04:00:00', 'backfill');
        }
        self::assertSame(3, $this->doses()->today($this->user)['streak']);

        // 21:30 UTC on 12-09 is 00:30 on 12-10 in Istanbul: a new local day.
        $late = $this->doses('2026-12-09 21:30:00');
        $state = $late->today($this->user);
        self::assertSame('2026-12-10', $state['today']);
        self::assertSame(0, $state['streak'], '12-09 has no dose, so the streak is broken.');
    }
}
