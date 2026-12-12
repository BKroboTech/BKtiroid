<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Secret scan over the files tracked by git (SPEC §10.5): the repository will be
 * public, so nothing personal or secret may ever be committed.
 */
final class RepoHygieneTest extends TestCase
{
    private const ALLOWED_MAIL = '/@(([a-z0-9-]+\.)*example\.(com|org|net)|[a-z0-9.-]+\.test|users\.noreply\.github\.com|anthropic\.com)$/i';

    /** The project's published contact address (README, SECURITY.md, docs). No other real address may appear. */
    private const PUBLIC_CONTACT = 'info@bahadirkondur.com';
    private const SKIP = '#^(composer\.lock|public/assets/(fonts|icons|brand|vendor)/)#';

    /** @return list<string> */
    private static function files(): array
    {
        $root = dirname(__DIR__, 2);
        if (!is_dir($root . '/.git')) {
            self::markTestSkipped('Not a git checkout.');
        }
        $out = @shell_exec('git -C ' . escapeshellarg($root) . ' ls-files -z');
        if (!is_string($out) || $out === '') {
            self::markTestSkipped('git is not available.');
        }

        return array_values(array_filter(explode("\0", $out), static fn (string $f): bool => $f !== ''));
    }

    public function testNoSecretFilesAreTracked(): void
    {
        $tracked = self::files();
        foreach (['config/config.php', '.env', 'install.lock'] as $forbidden) {
            self::assertNotContains($forbidden, $tracked);
        }
        foreach ($tracked as $f) {
            self::assertDoesNotMatchRegularExpression('#^storage/(?!(.*\.gitkeep|\.htaccess)$)#', $f, 'storage/ must stay untracked.');
            self::assertDoesNotMatchRegularExpression('/\.(pem|key|p12|pfx|sql\.gz|zip)$/i', $f, 'Key or dump file tracked: ' . $f);
        }
    }

    public function testNoSecretsInContent(): void
    {
        $root = dirname(__DIR__, 2);
        $problems = [];
        foreach (self::files() as $f) {
            if (preg_match(self::SKIP, $f) || !is_file($root . '/' . $f) || filesize($root . '/' . $f) > 2_000_000) {
                continue;
            }
            $text = (string) file_get_contents($root . '/' . $f);
            if (str_contains($text, "\0")) {
                continue; // binary
            }
            if (preg_match('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', $text)) {
                $problems[] = $f . ': private key';
            }
            if (preg_match_all('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $text, $m)) {
                foreach (array_unique($m[0]) as $mail) {
                    if (strcasecmp($mail, self::PUBLIC_CONTACT) !== 0 && !preg_match(self::ALLOWED_MAIL, $mail) && !preg_match('/^[a-z0-9-]+@[0-9.]+$/i', $mail)) {
                        $problems[] = $f . ': e-mail address ' . $mail;
                    }
                }
            }
            if (!str_starts_with($f, 'tests/') && preg_match_all("/['\"](password|pass|secret|private_key|vapid_private|api_key|token)['\"]\\s*=>\\s*'([^']{6,})'/i", $text, $m, PREG_SET_ORDER)) {
                foreach ($m as $hit) {
                    if (!preg_match('/^(CHANGE_ME|change-me|your[_-].*|example.*|placeholder|\.\.\.)$/i', $hit[2])) {
                        $problems[] = $f . ': value for ' . $hit[1];
                    }
                }
            }
        }
        self::assertSame([], $problems);
    }
}
