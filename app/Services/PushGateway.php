<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sends one web push message. Result: 'ok', 'expired' (subscription is gone,
 * delete it) or 'failed'.
 */
interface PushGateway
{
    public function isConfigured(): bool;

    /**
     * @param array<string, mixed> $subscription push_subscriptions row
     * @param array{title: string, body: string, url: string, tag: string} $payload
     */
    public function send(array $subscription, array $payload, int $ttl): string;
}
