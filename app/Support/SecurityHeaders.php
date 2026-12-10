<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Security headers applied to every dynamic response (SPEC §10.1).
 * Only first-party resources are allowed: no CDN, analytics or inline code.
 */
final class SecurityHeaders
{
    public const CSP = "default-src 'self'; "
        . "script-src 'self'; "
        . "style-src 'self'; "
        . "img-src 'self' data: blob:; "
        . "font-src 'self'; "
        . "connect-src 'self'; "
        . "manifest-src 'self'; "
        . "worker-src 'self'; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'none'";

    public static function apply(Response $response, bool $https): Response
    {
        if ($response->header('Content-Security-Policy') === null) {
            $response = $response->withHeader('Content-Security-Policy', self::CSP);
        }
        $response = $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'no-referrer')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin');

        if ($https) {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($response->header('Cache-Control') === null) {
            // Pages contain personal health data: never store them in shared caches.
            $response = $response->withHeader('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
