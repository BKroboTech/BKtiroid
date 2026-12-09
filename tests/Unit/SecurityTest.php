<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\AuthService;
use App\Support\Csrf;
use App\Support\Passwords;
use App\Support\Response;
use App\Support\SecurityHeaders;
use App\Support\Vapid;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCsrfTokenIsStableAndVerified(): void
    {
        $token = Csrf::token();
        self::assertSame(64, strlen($token));
        self::assertSame($token, Csrf::token());
        self::assertTrue(Csrf::verify($token));
        self::assertFalse(Csrf::verify('wrong'));
        self::assertFalse(Csrf::verify(null));
    }

    public function testCsrfFailsWithoutSessionToken(): void
    {
        self::assertFalse(Csrf::verify(''));
        self::assertFalse(Csrf::verify('anything'));
    }

    public function testPasswordAndPinHashing(): void
    {
        $hash = Passwords::hash('correct horse battery');
        self::assertTrue(Passwords::verify('correct horse battery', $hash));
        self::assertFalse(Passwords::verify('wrong', $hash));
        self::assertStringNotContainsString('correct', $hash);
    }

    public function testPinAndPasswordRules(): void
    {
        self::assertTrue(Passwords::isValidPin('0123'));
        self::assertFalse(Passwords::isValidPin('123'));
        self::assertFalse(Passwords::isValidPin('12a4'));
        self::assertFalse(Passwords::isValidPin('12345'));
        self::assertFalse(Passwords::isValidPassword(str_repeat('x', Passwords::MIN_PASSWORD_LENGTH - 1)));
        self::assertTrue(Passwords::isValidPassword(str_repeat('x', Passwords::MIN_PASSWORD_LENGTH)));
    }

    public function testSecurityHeaders(): void
    {
        $response = SecurityHeaders::apply(Response::html('x'), true);
        self::assertStringContainsString("default-src 'self'", (string) $response->header('Content-Security-Policy'));
        self::assertStringContainsString("frame-ancestors 'none'", (string) $response->header('Content-Security-Policy'));
        self::assertStringNotContainsString('unsafe-inline', (string) $response->header('Content-Security-Policy'));
        self::assertSame('nosniff', $response->header('X-Content-Type-Options'));
        self::assertSame('no-referrer', $response->header('Referrer-Policy'));
        self::assertSame('DENY', $response->header('X-Frame-Options'));
        self::assertSame('no-store, private', $response->header('Cache-Control'));
        self::assertNotNull($response->header('Strict-Transport-Security'));

        self::assertNull(SecurityHeaders::apply(Response::html('x'), false)->header('Strict-Transport-Security'));
    }

    public function testVapidKeysHaveTheExpectedShape(): void
    {
        $keys = Vapid::generate();
        $public = base64_decode(strtr($keys['public'], '-_', '+/'), true);
        $private = base64_decode(strtr($keys['private'], '-_', '+/'), true);
        self::assertSame(65, strlen((string) $public));
        self::assertSame("\x04", $public[0]);
        self::assertSame(32, strlen((string) $private));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $keys['public']);
    }

    public function testRandomTokensAreUrlSafeAndLongEnough(): void
    {
        $token = AuthService::randomToken(32);
        self::assertSame(43, strlen($token));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]+$/', $token);
        self::assertNotSame($token, AuthService::randomToken(32));
    }

    public function testDeviceNameDoesNotLeakTheFullUserAgent(): void
    {
        $ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
        self::assertSame('iPhone Safari', AuthService::deviceName($ua));
        self::assertSame('Windows Edge', AuthService::deviceName('Mozilla/5.0 (Windows NT 10.0) Chrome/130 Safari/537.36 Edg/130'));
        self::assertSame('?', AuthService::deviceName(''));
    }
}
