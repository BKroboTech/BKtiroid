<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DeviceRepository;
use App\Repositories\UserRepository;
use App\Support\LoginThrottle;
use App\Support\Passwords;

/**
 * Settings › Security (SPEC §10.2): change password or PIN with the current
 * password, list and forget remembered devices.
 */
final class SecurityService
{
    public function __construct(private UserRepository $users, private DeviceRepository $devices)
    {
    }

    /**
     * @param array<string, mixed> $user
     * @return array{error: string|null, seconds?: int, revoked?: int}
     */
    public function changePassword(array $user, string $current, string $new, string $confirm, ?int $keepDeviceId): array
    {
        $check = $this->verifyCurrent($user, $current);
        if ($check !== null) {
            return $check;
        }
        if (!Passwords::isValidPassword($new)) {
            return ['error' => 'security.error.password_short'];
        }
        if (!hash_equals($new, $confirm)) {
            return ['error' => 'security.error.mismatch'];
        }
        $this->users->updatePasswordHash((int) $user['id'], Passwords::hash($new));

        return ['error' => null, 'revoked' => $this->devices->revokeOthers((int) $user['id'], $keepDeviceId)];
    }

    /**
     * @param array<string, mixed> $user
     * @return array{error: string|null, seconds?: int}
     */
    public function changePin(array $user, string $current, string $pin, string $confirm): array
    {
        $check = $this->verifyCurrent($user, $current);
        if ($check !== null) {
            return $check;
        }
        if (!Passwords::isValidPin($pin)) {
            return ['error' => 'security.error.pin'];
        }
        if (!hash_equals($pin, $confirm)) {
            return ['error' => 'security.error.mismatch'];
        }
        $this->users->updatePinHash((int) $user['id'], Passwords::hash($pin));
        $this->users->resetPinFailures((int) $user['id']);

        return ['error' => null];
    }

    /**
     * @param array<string, mixed> $user
     * @return list<array<string, mixed>>
     */
    public function devices(array $user, ?int $currentId): array
    {
        return array_map(static fn (array $d): array => $d + ['current' => (int) $d['id'] === $currentId], $this->devices->activeForUser((int) $user['id']));
    }

    /** Forgets another device of this user; this browser is signed out with "Sign out" instead. */
    public function forget(array $user, int $id, ?int $currentId): bool
    {
        return $id !== $currentId && $this->devices->revokeForUser((int) $user['id'], $id);
    }

    /**
     * Same throttling as the sign-in form (SPEC §10.2).
     *
     * @param array<string, mixed> $user
     * @return array{error: string, seconds?: int}|null
     */
    private function verifyCurrent(array $user, string $current): ?array
    {
        $id = (int) $user['id'];
        $fresh = $this->users->find($id) ?? $user;
        $wait = LoginThrottle::secondsLeft($fresh['password_locked_until'] ?? null);
        if ($wait > 0) {
            return ['error' => 'security.error.locked', 'seconds' => $wait];
        }
        if (!Passwords::verify($current, (string) $fresh['password_hash'])) {
            $failures = (int) $fresh['password_failures'] + 1;
            $this->users->recordPasswordFailure($id, $failures, LoginThrottle::lockUntil($failures));
            $delay = LoginThrottle::delayAfter($failures);

            return $delay > 0 ? ['error' => 'security.error.locked', 'seconds' => $delay] : ['error' => 'security.error.current'];
        }
        $this->users->resetAllFailures($id);

        return null;
    }
}
