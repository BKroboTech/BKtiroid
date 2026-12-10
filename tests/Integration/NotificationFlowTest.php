<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ChangeEventRepository;
use App\Repositories\DosePlanRepository;
use App\Repositories\MedicationRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\MedicationCatalog;
use App\Services\MedicationService;
use App\Services\NotificationFactory;
use App\Services\NotificationService;
use App\Services\PushGateway;
use App\Support\Database;
use PHPUnit\Framework\TestCase;

/**
 * Reminders, snooze, breakfast timer, appointments, push devices and the Shortcuts
 * status (F05–F09) against a real database, with a fake push gateway. Sample data only.
 * Day: Wednesday 2026-12-09, Istanbul (UTC+3).
 */
final class NotificationFlowTest extends TestCase
{
    private const P256DH = 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM';
    private const AUTH = 'tBHItJI5svbpez7KI4CCXg';

    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private FakePushGateway $push;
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
        (new SettingsRepository($this->db))->seedDefaults($id);
        $meds = new MedicationService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new SettingsRepository($this->db),
            new MedicationCatalog(), new ChangeEventRepository($this->db), '2026-12-01 05:00:00'
        );
        $medId = $meds->choose($this->user, 'euthyrox', null, null, '2026-12-01');
        foreach ((new MedicationRepository($this->db))->strengths((int) $medId) as $s) {
            $this->ids[(int) $s['strength_ug']] = (int) $s['id'];
        }
        $meds->toggleStrength($this->user, $this->ids[150]);
        $meds->toggleStrength($this->user, $this->ids[50]);
        self::assertNull($meds->savePlan($this->user, 'daily', ['all' => [$this->ids[150] => 1, $this->ids[50] => 1]], '2026-12-01', null));
        $this->push = new FakePushGateway();
    }

    /** @param string $local "HH:MM" on 2026-12-09 in Istanbul */
    private function at(string $local): NotificationService
    {
        [$h, $m] = array_map('intval', explode(':', $local));
        $utc = gmdate('Y-m-d H:i:s', gmmktime($h - 3, $m, 0, 12, 9, 2026));

        return NotificationFactory::make($this->db, $this->push, $utc);
    }

    private function subscribe(string $endpoint = 'https://push.example.com/send/abc'): void
    {
        self::assertNull($this->at('07:00')->subscribe($this->user, $endpoint, self::P256DH, self::AUTH, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) Version/17.2 Mobile/15E148 Safari/604.1'));
    }

    public function testSettingsValidation(): void
    {
        $s = $this->at('07:00');
        $ok = ['reminder_time' => '07:00', 'final_alert_time' => '09:00', 'snooze_minutes' => '15', 'breakfast_wait_minutes' => '45', 'breakfast_timer_enabled' => '1'];
        self::assertSame('notify.error.time', $s->saveSettings($this->user, ['reminder_time' => '7'] + $ok));
        self::assertSame('notify.error.final_order', $s->saveSettings($this->user, ['final_alert_time' => '06:00'] + $ok));
        self::assertSame('notify.error.snooze', $s->saveSettings($this->user, ['snooze_minutes' => '2'] + $ok));
        self::assertSame('notify.error.breakfast', $s->saveSettings($this->user, ['breakfast_wait_minutes' => '500'] + $ok));
        self::assertNull($s->saveSettings($this->user, $ok));
        self::assertSame(['reminder_time' => '07:00', 'final_alert_time' => '09:00', 'snooze_minutes' => 15, 'breakfast_wait_minutes' => 45, 'breakfast_timer_enabled' => true], $s->settings($this->user));
        self::assertNull($s->saveSettings($this->user, ['breakfast_timer_enabled' => ''] + $ok));
        self::assertFalse($s->settings($this->user)['breakfast_timer_enabled']);
    }

    public function testReminderIsSentOnceAndOnlyWithDevices(): void
    {
        self::assertSame(['sent' => 0, 'delivered' => 0], $this->at('07:34')->run($this->user), 'No device: nothing sent or logged.');

        self::assertSame('notify.error.subscription', $this->at('07:00')->subscribe($this->user, 'http://insecure.example.com', self::P256DH, self::AUTH, ''));
        $this->subscribe();
        $this->subscribe(); // same endpoint: refreshed, not duplicated
        $devices = $this->at('07:00')->subscriptions($this->user);
        self::assertCount(1, $devices);
        self::assertSame('iPhone · Safari', $devices[0]['device']);

        self::assertSame(['sent' => 0, 'delivered' => 0], $this->at('07:20')->run($this->user), 'Before the reminder time.');
        self::assertSame(['sent' => 1, 'delivered' => 1], $this->at('07:34')->run($this->user));
        self::assertSame('Sabah dozu zamanı', $this->push->sent[0]['title']);
        self::assertSame('Euthyrox 200 mcg (150 + 50) · aç karnına', $this->push->sent[0]['body']);
        self::assertSame(['sent' => 0, 'delivered' => 0], $this->at('07:49')->run($this->user), 'Not repeated.');
        self::assertSame(1, (int) $this->db->scalar("SELECT delivered FROM notifications_log WHERE type = 'reminder'"));
    }

    public function testSnooze(): void
    {
        $this->subscribe();
        $this->at('07:34')->run($this->user);
        self::assertSame('07:50', $this->at('07:40')->snooze($this->user));
        $day = ['total_ug' => 0, 'today' => '2026-12-09', 'entries' => [], 'date' => '2026-12-09'];
        self::assertSame('07:50', $this->at('07:41')->todayInfo($this->user, $day)['snooze']);
        self::assertSame(0, $this->at('07:45')->run($this->user)['sent']);
        self::assertSame(1, $this->at('07:52')->run($this->user)['sent']);
        self::assertCount(2, $this->push->sent, 'Reminder + snooze.');
        self::assertNull($this->at('07:53')->todayInfo($this->user, $day)['snooze']);
        self::assertSame(0, $this->at('08:10')->run($this->user)['sent'], 'A snooze is sent once.');

        // Taking the dose cancels a pending snooze.
        $this->at('08:20')->snooze($this->user);
        $this->take('08:22');
        self::assertSame(0, $this->at('08:40')->run($this->user)['sent']);
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM snoozes WHERE sent_at IS NULL'));
        self::assertNull($this->at('08:41')->snooze($this->user), 'No snooze once a dose is logged.');
    }

    public function testBreakfastTimer(): void
    {
        $this->subscribe();
        $this->take('07:34');
        $doses = new \App\Services\DoseService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new \App\Repositories\DoseLogRepository($this->db),
            new SettingsRepository($this->db), gmdate('Y-m-d H:i:s', gmmktime(4, 50, 0, 12, 9, 2026))
        );
        $info = $this->at('07:50')->todayInfo($this->user, $doses->today($this->user));
        self::assertSame('08:04', $info['breakfast']['end']);
        self::assertSame(14, $info['breakfast']['minutes_left']);
        self::assertFalse($info['breakfast']['done']);

        self::assertSame(0, $this->at('08:00')->run($this->user)['sent']);
        self::assertSame(1, $this->at('08:05')->run($this->user)['sent']);
        self::assertSame('Kahvaltı yapabilirsin', $this->push->sent[0]['title']);
        self::assertSame(0, $this->at('08:20')->run($this->user)['sent']);
    }

    public function testAppointmentNotices(): void
    {
        $this->subscribe();
        $s = $this->at('07:00');
        self::assertSame('appointment.error.date', $s->addAppointment($this->user, 'lab', '2026-12-08', '', ''));
        self::assertSame('appointment.error.kind', $s->addAppointment($this->user, 'x', '2026-12-12', '', ''));
        self::assertSame('appointment.error.time', $s->addAppointment($this->user, 'lab', '2026-12-12', '8', ''));
        self::assertNull($s->addAppointment($this->user, 'lab', '2026-12-12', '', 'Aç karnına'));
        self::assertNull($s->addAppointment($this->user, 'doctor', '2026-12-09', '14:00', ''));
        self::assertNull($s->addAppointment($this->user, 'doctor', '2026-12-20', '', ''));
        $list = $s->appointments($this->user);
        self::assertSame([0, 3, 11], array_column($list['upcoming'], 'days'));

        $this->take('07:10'); // no dose reminder
        $this->db->execute('UPDATE dose_logs SET created_at = taken_at');
        self::assertSame(2, $this->at('07:31')->run($this->user)['sent']);
        $titles = array_column($this->push->sent, 'title');
        self::assertContains('Tahlil günü yaklaşıyor', $titles);
        self::assertContains('Doktor randevusu yaklaşıyor', $titles);
        $bodies = array_column($this->push->sent, 'body');
        self::assertContains('3 gün sonra (12 Aralık 2026). · Aç karnına', $bodies);
        self::assertContains('Bugün 14:00.', $bodies);
        self::assertSame(0, $this->at('09:00')->run($this->user)['sent'], 'Once a day.');
    }

    public function testExpiredDevicesAreRemoved(): void
    {
        $this->subscribe();
        $this->push->result = 'expired';
        self::assertSame(['sent' => 1, 'delivered' => 0], $this->at('07:34')->run($this->user));
        self::assertSame([], $this->at('07:35')->subscriptions($this->user));
        self::assertNull($this->at('07:36')->sendTest($this->user), 'No device left.');
    }

    public function testShortcutStatus(): void
    {
        $s = $this->at('07:00');
        self::assertNull($s->shortcutToken($this->user));
        $token = $s->regenerateShortcut($this->user);
        self::assertMatchesRegularExpression('/^[a-f0-9]{48}$/', $token);
        self::assertSame((int) $this->user['id'], $s->shortcutUser($token));
        self::assertNull($s->shortcutUser('x' . substr($token, 1)));
        self::assertSame(['date' => '2026-12-09', 'taken' => false, 'total_ug' => 0, 'target_ug' => 200], $this->at('09:30')->status($this->user));
        self::assertSame(0, (int) $this->db->scalar('SELECT COUNT(*) FROM shortcut_tokens WHERE token_hash = ?', [$token]), 'Only the hash is stored.');

        $new = $s->regenerateShortcut($this->user);
        self::assertNull($s->shortcutUser($token), 'The old token stops working.');
        self::assertNotNull($s->shortcutUser($new));
        $s->revokeShortcut($this->user);
        self::assertNull($s->shortcutUser($new));
        self::assertNull($s->shortcutToken($this->user));
    }

    private function take(string $local): void
    {
        [$h, $m] = array_map('intval', explode(':', $local));
        $doses = new \App\Services\DoseService(
            new MedicationRepository($this->db), new DosePlanRepository($this->db), new \App\Repositories\DoseLogRepository($this->db),
            new SettingsRepository($this->db), gmdate('Y-m-d H:i:s', gmmktime($h - 3, $m, 0, 12, 9, 2026))
        );
        self::assertSame(2, $doses->takeAll($this->user));
        // created_at uses the real clock; align it with the test clock.
        $this->db->execute('UPDATE dose_logs SET created_at = taken_at');
    }
}

/** Records payloads instead of sending them. */
final class FakePushGateway implements PushGateway
{
    /** @var list<array<string, mixed>> */
    public array $sent = [];
    public string $result = 'ok';

    public function isConfigured(): bool
    {
        return true;
    }

    public function send(array $subscription, array $payload, int $ttl): string
    {
        $this->sent[] = $payload;

        return $this->result;
    }
}
