<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Reversible encryption for the few secrets the server must read back later
 * (the backup password, F31). AES-256-GCM with a key derived from APP_KEY, so a
 * leaked database alone does not reveal them.
 */
final class Secrets
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';

    public function __construct(private string $appKey)
    {
    }

    public static function fromConfig(): ?self
    {
        $key = (string) App::config()->get('app.key', '');

        return self::usable($key) ? new self($key) : null;
    }

    public static function usable(string $key): bool
    {
        return strlen($key) >= 16 && $key !== 'CHANGE_ME';
    }

    public function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed');
        }

        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public function decrypt(string $stored): ?string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            return null;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), self::CIPHER, $this->key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        return $plain === false ? null : $plain;
    }

    private function key(): string
    {
        return hash_hkdf('sha256', $this->appKey, 32, 'bktiroid-secrets');
    }
}
