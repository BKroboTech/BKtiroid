<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Generates VAPID (Web Push) keys: an ECDSA P-256 key pair, encoded as
 * base64url — public key as the uncompressed point (65 bytes), private key
 * as the 32-byte scalar. Uses only ext-openssl (no gmp needed).
 */
final class Vapid
{
    /** @return array{public: string, private: string} */
    public static function generate(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $key = @openssl_pkey_new($options);
        if ($key === false) {
            // Windows builds may need an explicit openssl.cnf.
            foreach (self::opensslConfigCandidates() as $cnf) {
                $key = @openssl_pkey_new($options + ['config' => $cnf]);
                if ($key !== false) {
                    break;
                }
            }
        }
        while (openssl_error_string() !== false) {
            // drain the OpenSSL error queue
        }
        if ($key === false) {
            throw new RuntimeException('OpenSSL could not create an EC P-256 key.');
        }
        $details = openssl_pkey_get_details($key);
        $ec = is_array($details) ? ($details['ec'] ?? null) : null;
        if (!is_array($ec) || !isset($ec['x'], $ec['y'], $ec['d'])) {
            throw new RuntimeException('OpenSSL returned no EC key details.');
        }
        $x = str_pad($ec['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
        $d = str_pad($ec['d'], 32, "\0", STR_PAD_LEFT);

        return [
            'public' => self::base64url("\x04" . $x . $y),
            'private' => self::base64url($d),
        ];
    }

    public static function base64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /** @return list<string> */
    private static function opensslConfigCandidates(): array
    {
        $candidates = [];
        $env = getenv('OPENSSL_CONF');
        if (is_string($env) && $env !== '') {
            $candidates[] = $env;
        }
        $candidates[] = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        $candidates[] = PHP_BINDIR . '/extras/ssl/openssl.cnf';

        return array_values(array_filter(array_unique($candidates), 'is_file'));
    }
}
