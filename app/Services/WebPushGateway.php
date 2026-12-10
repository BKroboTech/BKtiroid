<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Logger;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Web push via minishlink/web-push with the VAPID keys from config.php (SPEC §9.1).
 */
final class WebPushGateway implements PushGateway
{
    private ?WebPush $push = null;

    public function __construct(private string $publicKey, private string $privateKey, private string $subject)
    {
    }

    public function isConfigured(): bool
    {
        foreach ([$this->publicKey, $this->privateKey, $this->subject] as $v) {
            if ($v === '' || $v === 'CHANGE_ME') {
                return false;
            }
        }

        return true;
    }

    public function send(array $subscription, array $payload, int $ttl): string
    {
        if (!$this->isConfigured()) {
            return 'failed';
        }
        try {
            $this->push ??= new WebPush(['VAPID' => [
                'subject' => $this->subject,
                'publicKey' => $this->publicKey,
                'privateKey' => $this->privateKey,
            ]], ['TTL' => 3600, 'urgency' => 'high'], null, null, null, null, null);
            $report = $this->push->sendOneNotification(
                Subscription::create([
                    'endpoint' => (string) $subscription['endpoint'],
                    'keys' => ['p256dh' => (string) $subscription['p256dh'], 'auth' => (string) $subscription['auth']],
                    'contentEncoding' => 'aes128gcm',
                ]),
                (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
                ['TTL' => $ttl]
            );
            if ($report->isSuccess()) {
                return 'ok';
            }
            if ($report->isSubscriptionExpired()) {
                return 'expired';
            }
            Logger::warning('Push failed', ['reason' => self::clean($report->getReason())]);
        } catch (Throwable $e) {
            Logger::warning('Push error', ['error' => self::clean($e->getMessage())]);
        }

        return 'failed';
    }

    /** Log text without push endpoint URLs (they act as delivery credentials). */
    private static function clean(string $text): string
    {
        return mb_substr((string) preg_replace('#https?://\S+#', '[url]', $text), 0, 200);
    }
}
