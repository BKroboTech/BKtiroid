<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Password and PIN hashing: Argon2id when available, bcrypt otherwise (SPEC §10.2).
 */
final class Passwords
{
    public const MIN_PASSWORD_LENGTH = 10;

    public static function algorithm(): string|int|null
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    public static function hash(string $secret): string
    {
        return password_hash($secret, self::algorithm());
    }

    public static function verify(string $secret, string $hash): bool
    {
        return password_verify($secret, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, self::algorithm());
    }

    public static function isValidPin(string $pin): bool
    {
        return preg_match('/^\d{4}$/', $pin) === 1;
    }

    public static function isValidPassword(string $password): bool
    {
        return mb_strlen($password) >= self::MIN_PASSWORD_LENGTH && mb_strlen($password) <= 200;
    }

    /** A hash used to keep timing constant when the user does not exist. */
    public static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= self::hash(bin2hex(random_bytes(16)));
    }
}
