<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DeviceRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Support\LoginThrottle;
use App\Support\Passwords;
use App\Support\Request;
use App\Support\Session;
use App\Support\SignInPrefs;

/**
 * Password + PIN authentication with remembered devices (F30, SPEC §10.2).
 *
 * - A device without a valid remember cookie must sign in with email + password;
 *   the device is then remembered (long-lived random token, only its hash is stored).
 * - On a remembered device, a new session (or one idle longer than
 *   "lock_after_minutes") requires the 4-digit PIN.
 */
final class AuthService
{
    public const DEVICE_COOKIE = 'bkt_device';
    public const DEVICE_LIFETIME = 365 * 86400;

    public const OK = 'ok';
    public const INVALID = 'invalid';
    public const LOCKED = 'locked';
    public const PASSWORD_REQUIRED = 'password_required';

    public function __construct(
        private UserRepository $users,
        private DeviceRepository $devices,
        private SettingsRepository $settings,
    ) {
    }

    /** @return array<string, mixed>|null the signed-in user, if the session is unlocked and fresh */
    public function user(): ?array
    {
        $uid = $_SESSION['auth']['uid'] ?? null;
        $last = $_SESSION['auth']['last'] ?? 0;
        if (!is_int($uid)) {
            return null;
        }
        $user = $this->users->find($uid);
        if ($user === null) {
            $this->lock();

            return null;
        }
        $idleLimit = 60 * max(1, (int) ($this->settings->get($uid, 'lock_after_minutes') ?? 15));
        if (time() - (int) $last > $idleLimit) {
            $this->lock();

            return null;
        }
        $_SESSION['auth']['last'] = time();

        return $user;
    }

    /** @return array<string, mixed>|null the active remembered device for this browser */
    public function device(Request $request): ?array
    {
        $cookie = $request->cookie(self::DEVICE_COOKIE);
        if ($cookie === null || preg_match('/^([A-Za-z0-9_-]{24})\.([A-Za-z0-9_-]{43})$/', $cookie, $m) !== 1) {
            return null;
        }
        $device = $this->devices->findActiveBySelector($m[1]);
        if ($device === null || !hash_equals((string) $device['token_hash'], hash('sha256', $m[2]))) {
            return null;
        }

        return $device;
    }

    /**
     * @return array{status: string, seconds?: int}
     */
    public function attemptPassword(string $email, string $password, Request $request): array
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            Passwords::verify($password, Passwords::dummyHash());

            return ['status' => self::INVALID];
        }
        $id = (int) $user['id'];
        $wait = LoginThrottle::secondsLeft($user['password_locked_until']);
        if ($wait > 0) {
            return ['status' => self::LOCKED, 'seconds' => $wait];
        }
        if (!Passwords::verify($password, (string) $user['password_hash'])) {
            $failures = (int) $user['password_failures'] + 1;
            $this->users->recordPasswordFailure($id, $failures, LoginThrottle::lockUntil($failures));
            $delay = LoginThrottle::delayAfter($failures);

            return $delay > 0 ? ['status' => self::LOCKED, 'seconds' => $delay] : ['status' => self::INVALID];
        }
        if (Passwords::needsRehash((string) $user['password_hash'])) {
            $this->users->updatePasswordHash($id, Passwords::hash($password));
        }
        $this->users->resetAllFailures($id);

        // Replace any previous remember token of this browser.
        $existing = $this->device($request);
        if ($existing !== null) {
            $this->devices->revoke((int) $existing['id']);
        }
        $this->rememberDevice($id, $request);
        $this->startSession($id);

        return ['status' => self::OK];
    }

    /**
     * @param array<string, mixed> $device
     * @return array{status: string, seconds?: int}
     */
    public function attemptPin(array $device, string $pin): array
    {
        $user = $this->users->find((int) $device['user_id']);
        if ($user === null) {
            return ['status' => self::PASSWORD_REQUIRED];
        }
        $id = (int) $user['id'];
        $failures = (int) $user['pin_failures'];
        if (LoginThrottle::pinRequiresPassword($failures)) {
            return ['status' => self::PASSWORD_REQUIRED];
        }
        $wait = LoginThrottle::secondsLeft($user['pin_locked_until']);
        if ($wait > 0) {
            return ['status' => self::LOCKED, 'seconds' => $wait];
        }
        if (!Passwords::isValidPin($pin) || !Passwords::verify($pin, (string) $user['pin_hash'])) {
            $failures++;
            $this->users->recordPinFailure($id, $failures, LoginThrottle::lockUntil($failures));
            if (LoginThrottle::pinRequiresPassword($failures)) {
                return ['status' => self::PASSWORD_REQUIRED];
            }
            $delay = LoginThrottle::delayAfter($failures);

            return $delay > 0 ? ['status' => self::LOCKED, 'seconds' => $delay] : ['status' => self::INVALID];
        }
        if (Passwords::needsRehash((string) $user['pin_hash'])) {
            $this->users->updatePinHash($id, Passwords::hash($pin));
        }
        $this->users->resetPinFailures($id);
        $this->devices->touch((int) $device['id']);
        $this->startSession($id);

        return ['status' => self::OK];
    }

    /** Ends the unlocked session; the device stays remembered (PIN next time). */
    public function lock(): void
    {
        unset($_SESSION['auth']);
        Session::regenerate();
    }

    /** Signs out and forgets this device (password required next time). */
    public function forgetDevice(Request $request): void
    {
        $device = $this->device($request);
        if ($device !== null) {
            $this->devices->revoke((int) $device['id']);
        }
        $this->setDeviceCookie('', time() - 3600, $request->isHttps());
        Session::destroy();
    }

    private function startSession(int $userId): void
    {
        Session::regenerate();
        $_SESSION['auth'] = ['uid' => $userId, 'last' => time()];
        // Language / theme picked on the sign-in or PIN screen (v1.2.0).
        $this->users->updatePreferences($userId, SignInPrefs::take());
    }

    private function rememberDevice(int $userId, Request $request): void
    {
        $selector = self::randomToken(18);   // 24 chars
        $validator = self::randomToken(32);  // 43 chars, 256 bits
        $this->devices->create($userId, $selector, hash('sha256', $validator), self::deviceName($request->userAgent()));
        $this->setDeviceCookie($selector . '.' . $validator, time() + self::DEVICE_LIFETIME, $request->isHttps());
    }

    private function setDeviceCookie(string $value, int $expires, bool $secure): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::DEVICE_COOKIE, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function randomToken(int $bytes): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    /** Short human-readable device label from the User-Agent (no fingerprinting). */
    public static function deviceName(string $userAgent): string
    {
        $os = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') => 'Mac',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => '?',
        };
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => '',
        };

        return trim($os . ' ' . $browser);
    }
}
