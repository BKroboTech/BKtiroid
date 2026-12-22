<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\SettingsController;
use App\Support\Request;
use PHPUnit\Framework\TestCase;

/** Top bar (v1.1.0): language and theme forms return to the page they came from, never elsewhere. */
final class TopBarTest extends TestCase
{
    private function back(string $value): ?string
    {
        return SettingsController::backPath(new Request('POST', '/settings/theme', [], ['back' => $value]));
    }

    public function testSameSitePathsAreKept(): void
    {
        foreach (['/', '/calendar?view=month&date=2026-12-01', '/labs?test=3', '/doctor?days=90'] as $path) {
            self::assertSame($path, $this->back($path));
        }
    }

    public function testOtherHostsAndOddValuesAreRejected(): void
    {
        foreach (['', 'calendar', '//evil.example.com', '/\\evil.example.com', 'https://evil.example.com', "/a\nb", '/a b', '/' . str_repeat('a', 600)] as $value) {
            self::assertNull($this->back($value), $value);
        }
    }

    public function testRoutesExist(): void
    {
        $routes = (string) file_get_contents(dirname(__DIR__, 2) . '/app/routes.php');
        self::assertStringContainsString("'/settings/language'", $routes);
        self::assertStringContainsString("'/settings/theme'", $routes);
    }
}
