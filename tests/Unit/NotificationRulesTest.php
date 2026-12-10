<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\NotificationRules;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class NotificationRulesTest extends TestCase
{
    private static function at(string $local): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-09 ' . $local, new DateTimeZone('Europe/Istanbul'));
    }

    /** @return list<string> */
    private static function types(array $due): array
    {
        return array_column($due, 'type');
    }

    private static function ctx(array $over = []): array
    {
        return $over + [
            'now' => self::at('07:34'),
            'reminder_time' => '07:30',
            'has_target' => true,
            'taken' => false,
            'sent' => [],
            'snooze' => null,
            'breakfast' => null,
        ];
    }

    public function testReminderWindow(): void
    {
        self::assertSame(['reminder'], self::types(NotificationRules::doseDue(self::ctx())));
        self::assertSame([], NotificationRules::doseDue(self::ctx(['now' => self::at('07:29')])));
        self::assertSame(['reminder'], self::types(NotificationRules::doseDue(self::ctx(['now' => self::at('10:29')]))));
        self::assertSame([], NotificationRules::doseDue(self::ctx(['now' => self::at('10:30')])), 'Window is 3 hours.');
        self::assertSame([], NotificationRules::doseDue(self::ctx(['sent' => ['reminder|']])), 'Once a day.');
        self::assertSame([], NotificationRules::doseDue(self::ctx(['taken' => true])));
        self::assertSame([], NotificationRules::doseDue(self::ctx(['has_target' => false])));
    }

    public function testSnoozeReplacesTheReminder(): void
    {
        $pending = ['id' => 7, 'until' => self::at('07:44')];
        self::assertSame([], NotificationRules::doseDue(self::ctx(['snooze' => $pending])), 'Not due yet, no reminder either.');
        $due = NotificationRules::doseDue(self::ctx(['snooze' => $pending, 'now' => self::at('07:45'), 'sent' => ['reminder|']]));
        self::assertSame([['type' => 'snooze', 'ref' => '7']], $due, 'Snoozes repeat even after the daily reminder.');
        self::assertSame([], NotificationRules::doseDue(self::ctx(['snooze' => $pending, 'now' => self::at('07:45'), 'taken' => true])));
    }

    public function testBreakfastTimer(): void
    {
        $b = ['end' => self::at('08:04'), 'logged' => self::at('07:35')];
        $base = ['taken' => true, 'breakfast' => $b];
        self::assertSame([], NotificationRules::doseDue(self::ctx($base + ['now' => self::at('08:00')])));
        self::assertSame(['breakfast'], self::types(NotificationRules::doseDue(self::ctx($base + ['now' => self::at('08:15')]))));
        self::assertSame([], NotificationRules::doseDue(self::ctx($base + ['now' => self::at('09:05')])), 'Too late: dropped.');
        self::assertSame([], NotificationRules::doseDue(self::ctx($base + ['now' => self::at('08:15'), 'sent' => ['breakfast|']])));
        $late = ['taken' => true, 'breakfast' => ['end' => self::at('08:04'), 'logged' => self::at('08:30')], 'now' => self::at('08:31')];
        self::assertSame([], NotificationRules::doseDue(self::ctx($late)), 'Logged after the wait ended: no notice.');
    }

    public function testDailyNotices(): void
    {
        $warnings = [
            ['type' => 'stock', 'ug' => 50, 'count' => 8, 'days' => 8],
            ['type' => 'prescription', 'days_left' => 20, 'ends_on' => '2026-12-29'],
        ];
        $appointments = [
            ['id' => 3, 'kind' => 'lab', 'local_date' => '2026-12-12', 'local_time' => null, 'note' => null],
            ['id' => 4, 'kind' => 'doctor', 'local_date' => '2026-12-09', 'local_time' => '14:00', 'note' => null],
            ['id' => 5, 'kind' => 'doctor', 'local_date' => '2026-12-11', 'local_time' => null, 'note' => null],
        ];
        self::assertSame([], NotificationRules::dailyDue(self::at('07:00'), '07:30', $warnings, $appointments, []));
        $due = NotificationRules::dailyDue(self::at('07:45'), '07:30', $warnings, $appointments, []);
        self::assertSame(['stock|ug50', 'prescription|', 'appointment|3:3', 'appointment|4:0'], array_map(static fn ($d) => $d['type'] . '|' . $d['ref'], $due));
        $due = NotificationRules::dailyDue(self::at('21:00'), '07:30', $warnings, $appointments, ['stock|ug50', 'appointment|3:3']);
        self::assertSame(['prescription|', 'appointment|4:0'], array_map(static fn ($d) => $d['type'] . '|' . $d['ref'], $due));
    }

    public function testGatewayNeedsRealKeys(): void
    {
        self::assertFalse((new \App\Services\WebPushGateway('CHANGE_ME', 'CHANGE_ME', 'mailto:admin@example.com'))->isConfigured());
        self::assertFalse((new \App\Services\WebPushGateway('', 'x', 'mailto:admin@example.com'))->isConfigured());
        $keys = \App\Support\Vapid::generate();
        self::assertTrue((new \App\Services\WebPushGateway($keys['public'], $keys['private'], 'mailto:admin@example.com'))->isConfigured());
    }

    public function testHelpers(): void
    {
        self::assertSame(450, NotificationRules::minutes('07:30'));
        self::assertTrue(NotificationRules::isTime('23:59'));
        self::assertFalse(NotificationRules::isTime('24:00'));
        self::assertFalse(NotificationRules::isTime('7:30'));
        self::assertSame('iPhone · Safari', NotificationRules::deviceName('Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Mobile/15E148 Safari/604.1'));
        self::assertSame('Windows · Edge', NotificationRules::deviceName('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 Edg/120.0'));
        self::assertSame('Android · Chrome', NotificationRules::deviceName('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36'));
        self::assertSame('?', NotificationRules::deviceName(''));
    }
}
