<?php

declare(strict_types=1);

namespace App\Support;

use App\Controllers\SettingsController;

/**
 * Language and theme on the sign-in and PIN screens (F34, F35, v1.2.0).
 *
 * Nobody is signed in there, so a choice never touches the account by itself: it waits in
 * the session and is written to the account only after a correct password or PIN. A cookie
 * keeps the last choice for a device that is not remembered.
 */
final class SignInPrefs
{
    public const THEME_COOKIE = 'bkt_theme';
    private const SESSION_KEY = 'signin_prefs';
    private const COOKIES = ['locale' => Kernel::LANG_COOKIE, 'theme' => self::THEME_COOKIE];

    /** Remembers a choice made before signing in; false when the value is not allowed. */
    public static function choose(string $field, string $value, Request $request): bool
    {
        if (!self::isValid($field, $value)) {
            return false;
        }
        $_SESSION[self::SESSION_KEY][$field] = $value;
        self::remember($field, $value, $request);

        return true;
    }

    /**
     * Value to show before signing in: this visit's choice, then the remembered device's
     * account, then the cookie.
     *
     * @param array<string, mixed>|null $deviceUser
     */
    public static function current(string $field, Request $request, ?array $deviceUser): ?string
    {
        $candidates = [
            $_SESSION[self::SESSION_KEY][$field] ?? null,
            $deviceUser[$field] ?? null,
            $request->cookie(self::COOKIES[$field]),
        ];
        foreach ($candidates as $value) {
            if (is_string($value) && self::isValid($field, $value)) {
                return $value;
            }
        }

        return null;
    }

    /** @return array<string, string> choices waiting for the account; they are cleared */
    public static function take(): array
    {
        $pending = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return is_array($pending) ? $pending : [];
    }

    /** Keeps the value in this browser so the sign-in screens match after signing out. */
    public static function remember(string $field, string $value, Request $request): void
    {
        if (headers_sent() || !self::isValid($field, $value)) {
            return;
        }
        setcookie(self::COOKIES[$field], $value, [
            'expires' => time() + 365 * 86400,
            'path' => '/',
            'secure' => $request->isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function isValid(string $field, string $value): bool
    {
        return match ($field) {
            'locale' => I18n::isSupported($value),
            'theme' => in_array($value, SettingsController::THEMES, true),
            default => false,
        };
    }
}
