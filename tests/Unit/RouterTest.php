<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Request;
use App\Support\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        $this->router = new Router();
        $this->router->get('/', static fn () => null);
        $this->router->get('/login', static fn () => null, ['access' => 'guest']);
        $this->router->post('/login', static fn () => null, ['access' => 'guest']);
        $this->router->get('/s/{token}', static fn () => null, ['access' => 'public']);
        $this->router->get('/labs/{id}/files/{file}', static fn () => null);
    }

    public function testMatchesStaticRoutesWithDefaults(): void
    {
        $match = $this->router->match('GET', '/');
        self::assertSame(200, $match['status']);
        self::assertSame('user', $match['options']['access']);
        self::assertTrue($match['options']['csrf']);
    }

    public function testExtractsParameters(): void
    {
        $match = $this->router->match('GET', '/labs/12/files/abc');
        self::assertSame(['id' => '12', 'file' => 'abc'], $match['params']);

        $match = $this->router->match('GET', '/s/AbC-123_x');
        self::assertSame('AbC-123_x', $match['params']['token']);
        self::assertSame('public', $match['options']['access']);
    }

    public function testParametersDoNotCrossSegments(): void
    {
        self::assertSame(404, $this->router->match('GET', '/s/a/b')['status']);
    }

    public function testMethodNotAllowedListsAllowedMethods(): void
    {
        $match = $this->router->match('DELETE', '/login');
        self::assertSame(405, $match['status']);
        self::assertSame(['GET', 'POST'], $match['allow']);
    }

    public function testHeadIsServedByGetRoutes(): void
    {
        self::assertSame(200, $this->router->match('HEAD', '/login')['status']);
    }

    public function testUnknownPathIs404(): void
    {
        self::assertSame(404, $this->router->match('GET', '/nope')['status']);
    }

    public function testRegexCharactersInPatternsAreLiteral(): void
    {
        $router = new Router();
        $router->get('/a.b', static fn () => null);
        self::assertSame(200, $router->match('GET', '/a.b')['status']);
        self::assertSame(404, $router->match('GET', '/axb')['status']);
    }

    public function testRequestPathNormalization(): void
    {
        self::assertSame('/', Request::normalizePath(''));
        self::assertSame('/', Request::normalizePath('/'));
        self::assertSame('/login', Request::normalizePath('/login/'));
        self::assertSame('/install/2', Request::normalizePath('install/2'));
    }
}
