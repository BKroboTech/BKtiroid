<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DoseLogRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\CalendarService;
use App\Services\DoseRules;
use App\Services\DoseService;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Dose plans and change timeline (F22, F23), history editing (F13) and the calendar
 * (F10, F11) against a real database. Sample data only.
 * Clock: 2026-12-09 (Wednesday) 07:34 in Istanbul.
 */
final class HistoryFlowTest extends TestCase
{
    private const NOW = '2026-12-09 04:34:00';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private MedicationRepository $medications;
    private DoseLogRepository $logs;
    private ChangeEventRepository $events;
    /** @var array<int, int> ug => strength id */
    private array $ids = [];

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $users = new UserRepository($this->db);
        $id = $users->create([
            'name' => null, 'email' => 'ornek@example.com', 'password_hash' => 'x', 'pin_hash' => 'x',
            'locale' => 'tr', 'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $users->find($id);
        $this->medications = new MedicationRepository($this->db);
        $this->logs = new DoseLogRepository($this->db);
        $this->events = new ChangeEventRepository($this->db);

        $medId = $this->meds()->choose($this->user, 'euthyrox', null, null, '2026-11-01');
        self::assertIsInt($medId);
        foreach ($this->medications->strengths($medId) as $s) {
            $this->ids[(int) $s['strength_ug']] = (int) $s['id'];
        }
        $this->meds()->toggleStrength($this->user, $this->ids[150]);
        $this->meds()->toggleStrength($this->user, $this->ids[50]);
        (new SettingsRepository($this->db))->set($id, DoseService::TRACKING_START_KEY, '2026-12-01');
    }

    private function meds(): MedicationService
    {
        return new MedicationService($this->medications, new DosePlanRepository($this->db), new SettingsRepository($this->db), new MedicationCatalog(), $this->events, self::NOW);
    }

    private function doses(): DoseService
    {
        return new DoseService($this->medications, new DosePlanRepository($this->db), $this->logs, new SettingsRepository($this->db), self::NOW);
    }

    private function calendar(): CalendarService
    {
        return new CalendarService(new DosePlanRepository($this->db), $this->logs, new SettingsRepository($this->db), $this->doses(), self::NOW);
    }

    /** @return array<string, array<int, int>> */
    private function weekly(int $weekday150, int $weekend150): array
    {
        $q = [];
        foreach (range(1, 7) as $d) {
            $q[(string) $d] = $d >= 6
                ? [$this->ids[150] => $weekend150]
                : [$this->ids[150] => $weekday150, $this->ids[50] => 1];
        }

        return $q;
    }

    public function testPlansAndTimeline(): void
    {
        $uid = (int) $this->user['id'];
        self::assertNull($this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-11-01', null));
        self::assertNull($this->meds()->savePlan($this->user, 'weekly', $this->weekly(1, 1), '2026-12-07', 'Ornek not'));
        // Saving the same plan again on the same day keeps a single event.
        self::assertNull($this->meds()->savePlan($this->user, 'weekly', $this->weekly(1, 1), '2026-12-07', 'Ornek not'));

        $events = $this->events->all($uid);
        self::assertCount(2, $events);
        self::assertSame('2026-12-07', (string) $events[0]['event_date']);
        self::assertSame(['type' => 'daily', 'targets' => ['all' => 150]], $events[0]['old']);
        self::assertSame(200, $events[0]['new']['targets']['1']);
        self::assertSame(150, $events[0]['new']['targets']['7']);
        self::assertSame('Ornek not', $events[0]['note']);
        self::assertNull($events[1]['old'], 'The first plan is the start entry.');

        // A plan identical to the previous one is not a change.
        self::assertNull($this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-11-20', null));
        self::assertCount(2, $this->events->all($uid));

        // Today (Wednesday) uses the weekday target.
        self::assertSame(200, $this->doses()->today($this->user)['target_ug']);

        // Brand change is recorded too.
        $this->meds()->choose($this->user, 'levotiron', null, null, '2026-12-09');
        $events = $this->events->all($uid);
        self::assertSame('medication', $events[0]['type']);
        self::assertSame(['name' => 'Euthyrox'], $events[0]['old']);
        self::assertSame(['name' => 'Levotiron'], $events[0]['new']);
    }

    public function testPlanValidation(): void
    {
        self::assertSame('medication.error.plan', $this->meds()->savePlan($this->user, 'monthly', [], '2026-12-09', null));
        self::assertSame('medication.error.plan_date', $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-02-30', null));
        self::assertSame('medication.error.plan_date', $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2028-01-01', null));
        self::assertSame('medication.error.plan', $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 9]], '2026-12-09', null));
        // Weekly: every day needs a tablet.
        $q = $this->weekly(1, 1);
        $q['7'] = [];
        self::assertSame('medication.error.plan_empty', $this->meds()->savePlan($this->user, 'weekly', $q, '2026-12-09', null));
        self::assertSame('medication.error.note', $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-12-09', str_repeat('x', 256)));
    }

    public function testStrengthUsedByAFuturePlanCannotBeDisabled(): void
    {
        $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-12-01', null);
        $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1, $this->ids[50] => 1]], '2026-12-20', null);
        self::assertSame('medication.error.in_plan', $this->meds()->toggleStrength($this->user, $this->ids[50]));
    }

    public function testBackfillInsideTheEditWindow(): void
    {
        $uid = (int) $this->user['id'];
        $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1, $this->ids[50] => 1]], '2026-12-01', null);

        // 12-03 is the 7th day back (today included): editable. 12-02 is not.
        self::assertTrue($this->doses()->isEditable($this->user, '2026-12-03'));
        self::assertFalse($this->doses()->isEditable($this->user, '2026-12-02'));
        self::assertFalse($this->doses()->isEditable($this->user, '2026-12-10'));
        self::assertSame('invalid', $this->doses()->take($this->user, $this->ids[150], false, '2026-12-02', '07:00')['status']);

        self::assertSame(2, $this->doses()->takeAll($this->user, '2026-12-08', '07:15'));
        $entries = $this->logs->forDate($uid, '2026-12-08');
        self::assertSame('backfill', (string) $entries[0]['source']);
        self::assertSame('2026-12-08 04:15:00', (string) $entries[0]['taken_at']);
        self::assertSame(DoseRules::FULL, $this->doses()->day($this->user, '2026-12-08')['status']);

        // Default time for a past day is the reminder time (07:30).
        self::assertSame('ok', $this->doses()->take($this->user, $this->ids[150], false, '2026-12-07')['status']);
        self::assertSame('2026-12-07 04:30:00', (string) $this->logs->forDate($uid, '2026-12-07')[0]['taken_at']);
        // A future time today is rejected.
        self::assertSame('invalid_time', $this->doses()->take($this->user, $this->ids[150], false, '2026-12-09', '08:00')['status']);

        // Double-dose guard works for past days as well.
        self::assertSame('confirm', $this->doses()->take($this->user, $this->ids[150], false, '2026-12-08', '09:00')['status']);

        // Time edit on a past day may use any time of that day.
        $id = (int) $entries[0]['id'];
        self::assertTrue($this->doses()->updateTimes($this->user, [$id => '22:00'], '2026-12-08'));
        self::assertSame('2026-12-08 19:00:00', (string) $this->logs->find($uid, $id)['taken_at']);
        self::assertSame('2026-12-08', $this->doses()->delete($this->user, $id));
    }

    public function testBackfillBeforeTrackingStartExtendsTracking(): void
    {
        $settings = new SettingsRepository($this->db);
        $uid = (int) $this->user['id'];
        $settings->set($uid, DoseService::TRACKING_START_KEY, '2026-12-08');
        $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1]], '2026-12-01', null);
        $this->doses()->take($this->user, $this->ids[150], false, '2026-12-05', '07:00');
        self::assertSame('2026-12-05', $settings->get($uid, DoseService::TRACKING_START_KEY));
    }

    public function testCalendarMonthSummary(): void
    {
        $uid = (int) $this->user['id'];
        $this->meds()->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1, $this->ids[50] => 1]], '2026-12-01', null);
        // 12-01..03 full, 12-04 different (150), 12-05..06 skipped, 12-07..08 full; today pending.
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-07', '2026-12-08'] as $d) {
            $this->logs->add($uid, null, $this->ids[150], 150, 1, $d, $d . ' 04:00:00', 'backfill');
            $this->logs->add($uid, null, $this->ids[50], 50, 1, $d, $d . ' 04:00:00', 'backfill');
        }
        $this->logs->add($uid, null, $this->ids[150], 150, 1, '2026-12-04', '2026-12-04 04:00:00', 'backfill');

        $cal = $this->calendar()->build($this->user, 'month', '2026-12-15');
        self::assertSame('2026-12-01', $cal['from']);
        self::assertSame(DoseRules::DIFFERENT, $cal['days']['2026-12-04']['status']);
        self::assertSame(DoseRules::PENDING, $cal['days']['2026-12-09']['status']);
        self::assertSame(DoseRules::NONE, $cal['days']['2026-12-20']['status']);
        self::assertSame(['full' => 5, 'different' => 1, 'taken' => 6, 'skipped' => 2, 'tracked' => 8, 'longest_gap' => 2, 'regularity' => 75, 'average_ug' => 192], $cal['summary']);
        self::assertSame(2, $cal['streak']);
        self::assertSame(0, $cal['current_gap'], 'Yesterday was taken; final alert (09:30) not passed yet.');
        self::assertCount(35, $cal['heatmap']);
        self::assertCount(7, $cal['week_strip']);

        $year = $this->calendar()->build($this->user, 'year', '2026-12-09');
        self::assertCount(12, $year['weeks']);
        self::assertSame($cal['summary'], $year['summary']);
        self::assertSame('month', $this->calendar()->build($this->user, 'bogus', null)['view']);
    }
}
