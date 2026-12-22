<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\DeviceRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Support\Database;
use App\Support\Migrator;
use App\Support\Passwords;
use App\Support\Paths;
use App\Support\Request;
use App\Support\SignInPrefs;
use PHPUnit\Framework\TestCase;

/**
 * Runs against a real, disposable MySQL/MariaDB database.
 * Set BKT_TEST_DB_NAME (and optionally _HOST, _PORT, _USER, _PASS); otherwise skipped.
 * WARNING: all BKtiroid tables in that database are dropped.
 */
final class AuthFlowTest extends TestCase
{
    private const EMAIL = 'ornek@example.com';
    private const PASSWORD = 'Ornek-Test-Sifre';
    private const PIN = '4826';

    private Database $db;
    private AuthService $auth;
    private UserRepository $users;
    private int $userId;

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();

        $this->users = new UserRepository($this->db);
        $this->userId = $this->users->create([
            'name' => null,
            'email' => self::EMAIL,
            'password_hash' => Passwords::hash(self::PASSWORD),
            'pin_hash' => Passwords::hash(self::PIN),
            'locale' => 'tr',
            'timezone' => 'Europe/Istanbul',
        ]);
        $settings = new SettingsRepository($this->db);
        $settings->seedDefaults($this->userId);
        $this->auth = new AuthService($this->users, new DeviceRepository($this->db), $settings);
        $_SESSION = [];
    }

    private function request(?string $deviceCookie = null): Request
    {
        $cookies = $deviceCookie === null ? [] : [AuthService::DEVICE_COOKIE => $deviceCookie];

        return new Request('POST', '/login', [], [], ['HTTP_USER_AGENT' => 'PHPUnit'], $cookies);
    }

    /** Signs in with the password and returns a valid device cookie value for the new device. */
    private function signInAndGetDeviceCookie(): string
    {
        self::assertSame(AuthService::OK, $this->auth->attemptPassword(self::EMAIL, self::PASSWORD, $this->request())['status']);
        // The cookie itself is not observable in CLI; create a known device token directly instead.
        $selector = AuthService::randomToken(18);
        $validator = AuthService::randomToken(32);
        (new DeviceRepository($this->db))->create($this->userId, $selector, hash('sha256', $validator), 'Test');

        return $selector . '.' . $validator;
    }

    public function testMigrationsAreRecordedOnce(): void
    {
        $migrator = new Migrator($this->db, Paths::root('database/migrations'));
        self::assertSame([], $migrator->pending());
        self::assertSame([], $migrator->migrate());
    }

    public function testPasswordSignInStartsSessionAndRemembersDevice(): void
    {
        $result = $this->auth->attemptPassword('  ORNEK@example.com ', self::PASSWORD, $this->request());
        self::assertSame(AuthService::OK, $result['status']);
        self::assertSame($this->userId, $_SESSION['auth']['uid']);
        self::assertNotNull($this->auth->user());
        self::assertSame(1, (int) $this->db->scalar('SELECT COUNT(*) FROM devices WHERE revoked_at IS NULL'));
        $tokenHash = (string) $this->db->scalar('SELECT token_hash FROM devices LIMIT 1');
        self::assertSame(64, strlen($tokenHash));
    }

    public function testSignInScreenChoicesReachTheAccountOnlyAfterACorrectPin(): void
    {
        $cookie = $this->signInAndGetDeviceCookie();
        $this->auth->lock();
        $request = $this->request($cookie);
        $device = $this->auth->device($request);
        self::assertNotNull($device);
        $before = $this->users->find($this->userId);

        self::assertTrue(SignInPrefs::choose('locale', 'de', $request));
        self::assertTrue(SignInPrefs::choose('theme', 'light', $request));
        self::assertFalse(SignInPrefs::choose('theme', 'pink', $request));
        self::assertSame('light', SignInPrefs::current('theme', $request, $before));

        self::assertSame(AuthService::INVALID, $this->auth->attemptPin($device, '0000')['status']);
        self::assertSame($before['theme'], $this->users->find($this->userId)['theme']);
        self::assertSame('tr', $this->users->find($this->userId)['locale']);

        self::assertSame(AuthService::OK, $this->auth->attemptPin($device, self::PIN)['status']);
        $after = $this->users->find($this->userId);
        self::assertSame('light', $after['theme']);
        self::assertSame('de', $after['locale']);
        self::assertSame($before['timezone'], $after['timezone']);
        self::assertSame([], SignInPrefs::take());
    }

    public function testSignInScreensFollowTheRememberedAccountThenTheCookie(): void
    {
        $request = new Request('GET', '/login', [], [], [], [SignInPrefs::THEME_COOKIE => 'dark', 'bkt_lang' => 'en']);
        self::assertSame('light', SignInPrefs::current('theme', $request, ['theme' => 'light']));
        self::assertSame('dark', SignInPrefs::current('theme', $request, null));
        self::assertSame('en', SignInPrefs::current('locale', $request, null));
        self::assertNull(SignInPrefs::current('theme', $this->request(), null));
    }

    public function testWrongPasswordAndUnknownEmailAreIndistinguishable(): void
    {
        self::assertSame(AuthService::INVALID, $this->auth->attemptPassword(self::EMAIL, 'wrong-password', $this->request())['status']);
        self::assertSame(AuthService::INVALID, $this->auth->attemptPassword('nobody@example.com', 'whatever', $this->request())['status']);
        self::assertArrayNotHasKey('auth', $_SESSION);
    }

    public function testPasswordThrottleStartsAtFifthFailure(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            self::assertSame(AuthService::INVALID, $this->auth->attemptPassword(self::EMAIL, 'bad', $this->request())['status']);
        }
        $fifth = $this->auth->attemptPassword(self::EMAIL, 'bad', $this->request());
        self::assertSame(AuthService::LOCKED, $fifth['status']);
        self::assertSame(30, $fifth['seconds']);
        // Even the correct password is refused while locked.
        self::assertSame(AuthService::LOCKED, $this->auth->attemptPassword(self::EMAIL, self::PASSWORD, $this->request())['status']);
    }

    public function testPinFlowWithLockoutAndPasswordRecovery(): void
    {
        $cookie = $this->signInAndGetDeviceCookie();
        $this->auth->lock();
        self::assertNull($this->auth->user());

        $device = $this->auth->device($this->request($cookie));
        self::assertNotNull($device);

        // Correct PIN unlocks.
        self::assertSame(AuthService::OK, $this->auth->attemptPin($device, self::PIN)['status']);
        self::assertNotNull($this->auth->user());
        $this->auth->lock();

        // 4 wrong PINs: plain "invalid".
        for ($i = 1; $i <= 4; $i++) {
            self::assertSame(AuthService::INVALID, $this->auth->attemptPin($device, '0000')['status']);
        }
        // 5th: locked with a wait.
        $fifth = $this->auth->attemptPin($device, '0000');
        self::assertSame(AuthService::LOCKED, $fifth['status']);

        // Simulate waiting and keep failing up to 10 → password required.
        for ($i = 6; $i <= 10; $i++) {
            $this->db->execute('UPDATE users SET pin_locked_until = NULL WHERE id = ?', [$this->userId]);
            $result = $this->auth->attemptPin($device, '0000');
        }
        self::assertSame(AuthService::PASSWORD_REQUIRED, $result['status']);
        // Even the correct PIN is refused now.
        self::assertSame(AuthService::PASSWORD_REQUIRED, $this->auth->attemptPin($device, self::PIN)['status']);

        // Password sign-in resets the PIN counter.
        self::assertSame(AuthService::OK, $this->auth->attemptPassword(self::EMAIL, self::PASSWORD, $this->request($cookie))['status']);
        $user = $this->users->find($this->userId);
        self::assertSame(0, (int) $user['pin_failures']);
        self::assertNull($user['pin_locked_until']);
    }

    public function testTamperedOrRevokedDeviceCookieIsRejected(): void
    {
        $cookie = $this->signInAndGetDeviceCookie();
        [$selector] = explode('.', $cookie);

        self::assertNull($this->auth->device($this->request($selector . '.' . AuthService::randomToken(32))));
        self::assertNull($this->auth->device($this->request('garbage')));
        self::assertNotNull($this->auth->device($this->request($cookie)));

        $this->auth->forgetDevice($this->request($cookie));
        self::assertNull($this->auth->device($this->request($cookie)));
    }

    public function testIdleSessionLocksAutomatically(): void
    {
        $this->auth->attemptPassword(self::EMAIL, self::PASSWORD, $this->request());
        self::assertNotNull($this->auth->user());
        $_SESSION['auth']['last'] = time() - 16 * 60; // default lock_after_minutes = 15
        self::assertNull($this->auth->user());
        self::assertArrayNotHasKey('auth', $_SESSION);
    }
}
