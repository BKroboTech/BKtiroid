<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\PushSubscriptionRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\ShortcutTokenRepository;
use App\Support\App;
use App\Support\LocalTime;
use DateTimeImmutable;

/**
 * Reminders, snooze, breakfast timer, appointments, push subscriptions and the
 * Shortcuts status (F05–F09, SPEC §9).
 */
final class NotificationService
{
    public const SNOOZE_MIN = 5;
    public const SNOOZE_MAX = 60;
    public const BREAKFAST_MIN = 5;
    public const BREAKFAST_MAX = 180;
    public const KINDS = ['lab', 'doctor'];

    public function __construct(
        private DoseService $doses,
        private SupplyService $supply,
        private SettingsRepository $settings,
        private NotificationRepository $log,
        private PushSubscriptionRepository $subscriptions,
        private AppointmentRepository $appointments,
        private ShortcutTokenRepository $tokens,
        private PushGateway $gateway,
        private ?string $utcNow = null,
    ) {
    }

    // ---------- Settings ----------

    /**
     * @param array<string, mixed> $user
     * @return array{reminder_time: string, final_alert_time: string, snooze_minutes: int, breakfast_wait_minutes: int, breakfast_timer_enabled: bool}
     */
    public function settings(array $user): array
    {
        $uid = (int) $user['id'];

        return [
            'reminder_time' => (string) $this->settings->get($uid, 'reminder_time'),
            'final_alert_time' => (string) $this->settings->get($uid, 'final_alert_time'),
            'snooze_minutes' => (int) $this->settings->get($uid, 'snooze_minutes'),
            'breakfast_wait_minutes' => (int) $this->settings->get($uid, 'breakfast_wait_minutes'),
            'breakfast_timer_enabled' => $this->settings->get($uid, 'breakfast_timer_enabled') === '1',
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, string> $in
     * @return string|null error key
     */
    public function saveSettings(array $user, array $in): ?string
    {
        $reminder = trim($in['reminder_time'] ?? '');
        $final = trim($in['final_alert_time'] ?? '');
        if (!NotificationRules::isTime($reminder) || !NotificationRules::isTime($final)) {
            return 'notify.error.time';
        }
        if (NotificationRules::minutes($final) <= NotificationRules::minutes($reminder)) {
            return 'notify.error.final_order';
        }
        $snooze = self::intIn($in['snooze_minutes'] ?? '', self::SNOOZE_MIN, self::SNOOZE_MAX);
        if ($snooze === null) {
            return 'notify.error.snooze';
        }
        $wait = self::intIn($in['breakfast_wait_minutes'] ?? '', self::BREAKFAST_MIN, self::BREAKFAST_MAX);
        if ($wait === null) {
            return 'notify.error.breakfast';
        }
        $uid = (int) $user['id'];
        $this->settings->set($uid, 'reminder_time', $reminder);
        $this->settings->set($uid, 'final_alert_time', $final);
        $this->settings->set($uid, 'snooze_minutes', (string) $snooze);
        $this->settings->set($uid, 'breakfast_wait_minutes', (string) $wait);
        $this->settings->set($uid, 'breakfast_timer_enabled', ($in['breakfast_timer_enabled'] ?? '') === '1' ? '1' : '0');

        return null;
    }

    // ---------- Today screen: snooze and breakfast timer ----------

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $day DoseService::today()
     * @return array{snooze: string|null, snooze_minutes: int, breakfast: array{end: string, end_ms: int, done: bool, minutes_left: int}|null, breakfast_minutes: int}
     */
    public function todayInfo(array $user, array $day): array
    {
        $tz = $this->tz($user);
        $s = $this->settings($user);
        $pending = $this->log->pendingSnooze((int) $user['id']);
        $snooze = null;
        if ($pending !== null && (int) $day['total_ug'] === 0 && (string) $pending['local_date'] === $day['today']) {
            $snooze = LocalTime::fromUtc((string) $pending['until_at'], $tz)->format('H:i');
        }

        $breakfast = null;
        $b = $this->breakfastTimes($user, $day);
        if ($b !== null) {
            $now = $this->now($tz);
            $left = (int) ceil(($b['end']->getTimestamp() - $now->getTimestamp()) / 60);
            if ($left > -NotificationRules::BREAKFAST_GRACE_MINUTES) {
                $breakfast = [
                    'end' => $b['end']->format('H:i'),
                    'end_ms' => $b['end']->getTimestamp() * 1000,
                    'done' => $left <= 0,
                    'minutes_left' => max(0, $left),
                ];
            }
        }

        return ['snooze' => $snooze, 'snooze_minutes' => $s['snooze_minutes'], 'breakfast' => $breakfast, 'breakfast_minutes' => $s['breakfast_wait_minutes']];
    }

    /**
     * Snoozes today's reminder (F07). Returns the local time of the new reminder, or null.
     *
     * @param array<string, mixed> $user
     */
    public function snooze(array $user): ?string
    {
        $day = $this->doses->today($user);
        if ($day['setup'] !== null || $day['target_ug'] === null || (int) $day['total_ug'] > 0) {
            return null;
        }
        $tz = $this->tz($user);
        $until = $this->now($tz)->modify('+' . $this->settings($user)['snooze_minutes'] . ' minutes');
        $this->log->snooze((int) $user['id'], $day['today'], $until->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'));

        return $until->format('H:i');
    }

    // ---------- Cron ----------

    /**
     * Sends everything due for one user. Returns counts for the cron report.
     *
     * @param array<string, mixed> $user
     * @return array{sent: int, delivered: int}
     */
    public function run(array $user): array
    {
        $uid = (int) $user['id'];
        $tz = $this->tz($user);
        $now = $this->now($tz);
        $day = $this->doses->today($user);
        $today = $day['today'];
        $taken = (int) $day['total_ug'] > 0;
        $hasTarget = $day['setup'] === null && $day['target_ug'] !== null;
        $pending = $this->log->pendingSnooze($uid);
        if ($pending !== null && ($taken || !$hasTarget || (string) $pending['local_date'] !== $today)) {
            $this->log->cancelSnoozes($uid);
            $pending = null;
        }
        if (!$this->gateway->isConfigured() || $this->subscriptions->forUser($uid) === []) {
            return ['sent' => 0, 'delivered' => 0];
        }

        $settings = $this->settings($user);
        $sent = $this->log->sentKeys($uid, $today);
        $breakfast = $settings['breakfast_timer_enabled'] ? $this->breakfastTimes($user, $day) : null;
        $due = NotificationRules::doseDue([
            'now' => $now,
            'reminder_time' => $settings['reminder_time'],
            'has_target' => $hasTarget,
            'taken' => $taken,
            'sent' => $sent,
            'snooze' => $pending === null ? null : ['id' => (int) $pending['id'], 'until' => LocalTime::fromUtc((string) $pending['until_at'], $tz)],
            'breakfast' => $breakfast,
        ]);
        $daily = NotificationRules::dailyDue(
            $now,
            $settings['reminder_time'],
            $this->supply->warnings($user),
            $this->appointments->onDates($uid, [$today, LocalTime::addDays($today, NotificationRules::APPOINTMENT_DAYS_BEFORE)]),
            $sent
        );

        $count = ['sent' => 0, 'delivered' => 0];
        $this->withLocale($user, function () use ($user, $uid, $today, $day, $due, $daily, $settings, &$count): void {
            foreach ($due as $d) {
                if ($d['type'] === 'snooze') {
                    $this->log->markSnoozeSent((int) $d['ref'], $this->utc());
                } elseif (!$this->log->record($uid, $d['type'], $today, $d['ref'], $this->utc(), 0)) {
                    continue;
                }
                $delivered = $this->deliver($user, $this->doseMessage($d['type'], $day, $settings), $d['type'] === 'breakfast' ? 1800 : 3600);
                if ($d['type'] !== 'snooze') {
                    $this->log->setDelivered($uid, $d['type'], $today, $d['ref'], $delivered);
                }
                $count['sent']++;
                $count['delivered'] += $delivered;
            }
            foreach ($daily as $d) {
                if (!$this->log->record($uid, $d['type'], $today, $d['ref'], $this->utc(), 0)) {
                    continue;
                }
                $delivered = $this->deliver($user, $this->dailyMessage($d, $today), 43200);
                $this->log->setDelivered($uid, $d['type'], $today, $d['ref'], $delivered);
                $count['sent']++;
                $count['delivered'] += $delivered;
            }
        });

        return $count;
    }

    /**
     * Sends a test notification to every device. Null when push is not set up.
     *
     * @param array<string, mixed> $user
     */
    public function sendTest(array $user): ?int
    {
        if (!$this->gateway->isConfigured() || $this->subscriptions->forUser((int) $user['id']) === []) {
            return null;
        }

        return $this->withLocale($user, fn (): int => $this->deliver($user, [
            'title' => t('notify.test.title'),
            'body' => t('notify.test.body'),
            'url' => '/settings/notifications',
            'tag' => 'test',
        ], 600));
    }

    // ---------- Push subscriptions ----------

    public function pushConfigured(): bool
    {
        return $this->gateway->isConfigured();
    }

    /** @param array<string, mixed> $user */
    public function subscribe(array $user, string $endpoint, string $p256dh, string $auth, string $userAgent): ?string
    {
        $endpoint = trim($endpoint);
        if (strlen($endpoint) > 2000 || !str_starts_with($endpoint, 'https://') || filter_var($endpoint, FILTER_VALIDATE_URL) === false) {
            return 'notify.error.subscription';
        }
        if (!preg_match('/^[A-Za-z0-9_-]{80,100}={0,2}$/', $p256dh) || !preg_match('/^[A-Za-z0-9_-]{16,30}={0,2}$/', $auth)) {
            return 'notify.error.subscription';
        }
        $this->subscriptions->save((int) $user['id'], $endpoint, $p256dh, $auth, NotificationRules::deviceName($userAgent));

        return null;
    }

    /** @param array<string, mixed> $user */
    public function unsubscribe(array $user, string $endpoint): bool
    {
        return $this->subscriptions->deleteByEndpoint((int) $user['id'], trim($endpoint));
    }

    /** @param array<string, mixed> $user */
    public function deleteSubscription(array $user, int $id): bool
    {
        return $this->subscriptions->delete((int) $user['id'], $id);
    }

    /**
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function subscriptions(array $user): array
    {
        $tz = $this->tz($user);

        return array_map(static function (array $s) use ($tz): array {
            $s['added'] = LocalTime::fromUtc((string) $s['created_at'], $tz)->format('Y-m-d');
            $s['last_success'] = $s['last_success_at'] === null ? null : LocalTime::fromUtc((string) $s['last_success_at'], $tz)->format('Y-m-d');

            return $s;
        }, $this->subscriptions->forUser((int) $user['id']));
    }

    // ---------- Appointments (F09) ----------

    /**
     * @param array<string, mixed> $user
     * @return array{upcoming: list<array<string, mixed>>, past: list<array<string, mixed>>, today: string}
     */
    public function appointments(array $user): array
    {
        $today = LocalTime::today($this->tz($user), $this->utcNow);
        $add = static function (array $a) use ($today): array {
            $a['days'] = LocalTime::daysBetween($today, (string) $a['local_date']);

            return $a;
        };

        return [
            'upcoming' => array_map($add, $this->appointments->upcoming((int) $user['id'], $today)),
            'past' => array_map($add, $this->appointments->past((int) $user['id'], $today, 5)),
            'today' => $today,
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @return string|null error key
     */
    public function addAppointment(array $user, string $kind, string $date, string $time, string $note): ?string
    {
        if (!in_array($kind, self::KINDS, true)) {
            return 'appointment.error.kind';
        }
        $today = LocalTime::today($this->tz($user), $this->utcNow);
        if (!LocalTime::isDate($date) || $date < $today) {
            return 'appointment.error.date';
        }
        $time = trim($time);
        if ($time !== '' && !NotificationRules::isTime($time)) {
            return 'appointment.error.time';
        }
        $note = trim($note);
        if (mb_strlen($note) > 255) {
            return 'appointment.error.note';
        }
        $this->appointments->add((int) $user['id'], $kind, $date, $time === '' ? null : $time, $note === '' ? null : $note);

        return null;
    }

    /** @param array<string, mixed> $user */
    public function deleteAppointment(array $user, int $id): bool
    {
        return $this->appointments->delete((int) $user['id'], $id);
    }

    // ---------- Shortcuts status (F08, SPEC §9.3) ----------

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null active token row (never the token itself)
     */
    public function shortcutToken(array $user): ?array
    {
        return $this->tokens->active((int) $user['id']);
    }

    /** @param array<string, mixed> $user */
    public function regenerateShortcut(array $user): string
    {
        return $this->tokens->regenerate((int) $user['id']);
    }

    /** @param array<string, mixed> $user */
    public function revokeShortcut(array $user): void
    {
        $this->tokens->revoke((int) $user['id']);
    }

    public function shortcutUser(string $token): ?int
    {
        return $this->tokens->userFor($token);
    }

    /**
     * Read-only status for the Shortcuts automation; contains no personal data.
     *
     * @param array<string, mixed> $user
     * @return array{date: string, taken: bool, total_ug: int, target_ug: int|null}
     */
    public function status(array $user): array
    {
        $day = $this->doses->today($user);

        return [
            'date' => (string) $day['today'],
            'taken' => (int) $day['total_ug'] > 0,
            'total_ug' => (int) $day['total_ug'],
            'target_ug' => $day['target_ug'] === null ? null : (int) $day['target_ug'],
        ];
    }

    // ---------- Internals ----------

    /**
     * Breakfast timer: first dose of the day + wait minutes (F05).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $day
     * @return array{end: DateTimeImmutable, logged: DateTimeImmutable}|null
     */
    private function breakfastTimes(array $user, array $day): ?array
    {
        $s = $this->settings($user);
        if (!$s['breakfast_timer_enabled'] || $day['entries'] === [] || $day['date'] !== $day['today']) {
            return null;
        }
        $tz = $this->tz($user);
        $first = null;
        foreach ($day['entries'] as $e) {
            if ($first === null || (string) $e['taken_at'] < (string) $first['taken_at']) {
                $first = $e;
            }
        }
        $end = LocalTime::fromUtc((string) $first['taken_at'], $tz)->modify('+' . $s['breakfast_wait_minutes'] . ' minutes');

        return ['end' => $end, 'logged' => LocalTime::fromUtc((string) $first['created_at'], $tz)];
    }

    /**
     * @param array<string, mixed> $day
     * @param array<string, mixed> $settings
     * @return array{title: string, body: string, url: string, tag: string}
     */
    private function doseMessage(string $type, array $day, array $settings): array
    {
        if ($type === 'breakfast') {
            return [
                'title' => t('notify.breakfast.title'),
                'body' => t('notify.breakfast.body', ['minutes' => $settings['breakfast_wait_minutes']]),
                'url' => '/',
                'tag' => 'breakfast',
            ];
        }
        $composition = require dirname(__DIR__) . '/Views/partials/composition.php';
        $tablets = $day['tablets'];
        $dose = t('dose.mcg', ['value' => (int) $day['target_ug']]);
        $parts = count($tablets) > 1 || (($tablets[0]['qty'] ?? 1) > 1) ? ' (' . $composition($tablets, false) . ')' : '';

        return [
            'title' => t('notify.reminder.title'),
            'body' => t('notify.reminder.body', ['name' => (string) ($day['medication']['name'] ?? ''), 'dose' => $dose . $parts]),
            'url' => '/',
            'tag' => 'reminder',
        ];
    }

    /**
     * @param array{type: string, ref: string, item: array<string, mixed>} $d
     * @return array{title: string, body: string, url: string, tag: string}
     */
    private function dailyMessage(array $d, string $today): array
    {
        $w = $d['item'];
        if ($d['type'] === 'stock') {
            return [
                'title' => t('supply.warn.stock_title', ['ug' => $w['ug']]),
                'body' => $w['days'] !== null
                    ? t('supply.warn.stock_text', ['count' => $w['count'], 'days' => $w['days']])
                    : t('supply.warn.stock_text_nodays', ['count' => $w['count']]),
                'url' => '/supply',
                'tag' => 'stock-' . $d['ref'],
            ];
        }
        if ($d['type'] === 'prescription') {
            $left = (int) $w['days_left'];

            return [
                'title' => t('supply.warn.rx_title'),
                'body' => $left < 0 ? t('supply.warn.rx_expired', ['date' => format_date((string) $w['ends_on'])])
                    : ($left === 0 ? t('supply.warn.rx_today') : t('supply.warn.rx_text', ['days' => $left, 'date' => format_date((string) $w['ends_on'])])),
                'url' => '/supply',
                'tag' => 'prescription',
            ];
        }
        $isToday = (string) $w['local_date'] === $today;
        $when = $isToday
            ? ($w['local_time'] !== null ? t('notify.appointment.today_at', ['time' => $w['local_time']]) : t('notify.appointment.today'))
            : t('notify.appointment.in_days', ['days' => NotificationRules::APPOINTMENT_DAYS_BEFORE, 'date' => format_date((string) $w['local_date'])]);
        $note = trim((string) ($w['note'] ?? ''));

        return [
            'title' => t('notify.appointment.title.' . $w['kind']),
            'body' => $note === '' ? $when : $when . ' · ' . $note,
            'url' => '/appointments',
            'tag' => 'appointment-' . $w['id'],
        ];
    }

    /**
     * @param array<string, mixed> $user
     * @param array{title: string, body: string, url: string, tag: string} $payload
     */
    private function deliver(array $user, array $payload, int $ttl): int
    {
        $delivered = 0;
        foreach ($this->subscriptions->forUser((int) $user['id']) as $sub) {
            $result = $this->gateway->send($sub, $payload, $ttl);
            if ($result === 'ok') {
                $this->subscriptions->markSuccess((int) $sub['id']);
                $delivered++;
            } elseif ($result === 'expired') {
                $this->subscriptions->delete((int) $user['id'], (int) $sub['id']);
            } else {
                $this->subscriptions->markFailure((int) $sub['id']);
            }
        }

        return $delivered;
    }

    /**
     * Runs $fn with the user's language (cron has no request locale).
     *
     * @template T
     * @param array<string, mixed> $user
     * @param callable(): T $fn
     * @return T
     */
    private function withLocale(array $user, callable $fn): mixed
    {
        $i18n = App::i18n();
        $previous = $i18n->locale();
        $locale = (string) ($user['locale'] ?? '');
        if (\App\Support\I18n::isSupported($locale)) {
            $i18n->setLocale($locale);
        }
        try {
            return $fn();
        } finally {
            $i18n->setLocale($previous);
        }
    }

    private static function intIn(string $value, int $min, int $max): ?int
    {
        $value = trim($value);
        if (!preg_match('/^\d{1,4}$/', $value)) {
            return null;
        }
        $n = (int) $value;

        return $n >= $min && $n <= $max ? $n : null;
    }

    private function now(string $tz): DateTimeImmutable
    {
        return LocalTime::now($tz, $this->utcNow);
    }

    private function utc(): string
    {
        return $this->utcNow ?? gmdate('Y-m-d H:i:s');
    }

    /** @param array<string, mixed> $user */
    private function tz(array $user): string
    {
        return (string) ($user['timezone'] ?? 'Europe/Istanbul');
    }
}
