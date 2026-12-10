<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\DeviceRepository;
use App\Repositories\UserRepository;
use App\Services\SecurityService;
use App\Support\Database;
use App\Support\Logger;
use App\Support\Passwords;
use PHPUnit\Framework\TestCase;

/**
 * Settings › Security (SPEC §10.2): password / PIN change and remembered devices.
 * Sample data only.
 */
final class SecurityFlowTest extends TestCase
{
    private Database $db;
    /** @var array<string, mixed> */
    private array $user;
    private UserRepository $users;
    private DeviceRepository $devices;

    protected function setUp(): void
    {
        $this->db = TestDatabase::fresh();
        $this->users = new UserRepository($this->db);
        $this->devices = new DeviceRepository($this->db);
        $id = $this->users->create([
            'name' => null, 'email' => 'ornek@example.com', 'password_hash' => Passwords::hash('eski-sifre-123'),
            'pin_hash' => Passwords::hash('1234'), 'locale' => 'tr', 'timezone' => 'Europe/Istanbul',
        ]);
        $this->user = (array) $this->users->find($id);
    }

    private function service(): SecurityService
    {
        return new SecurityService($this->users, $this->devices);
    }

    public function testChangePasswordForgetsOtherDevices(): void
    {
        $uid = (int) $this->user['id'];
        $phone = $this->devices->create($uid, str_repeat('a', 24), str_repeat('0', 64), 'iPhone · Safari');
        $laptop = $this->devices->create($uid, str_repeat('b', 24), str_repeat('1', 64), 'Windows · Chrome');
        $s = $this->service();

        self::assertSame('security.error.current', $s->changePassword($this->user, 'yanlis', 'yeni-sifre-456', 'yeni-sifre-456', $phone)['error']);
        self::assertSame('security.error.password_short', $s->changePassword($this->user, 'eski-sifre-123', 'kisa', 'kisa', $phone)['error']);
        self::assertSame('security.error.mismatch', $s->changePassword($this->user, 'eski-sifre-123', 'yeni-sifre-456', 'yeni-sifre-789', $phone)['error']);
        $r = $s->changePassword($this->user, 'eski-sifre-123', 'yeni-sifre-456', 'yeni-sifre-456', $phone);
        self::assertNull($r['error']);
        self::assertSame(1, $r['revoked']);
        $fresh = (array) $this->users->find($uid);
        self::assertTrue(Passwords::verify('yeni-sifre-456', (string) $fresh['password_hash']));
        self::assertSame(0, (int) $fresh['password_failures'], 'Success resets the failure counter.');
        $left = $s->devices($this->user, $phone);
        self::assertCount(1, $left);
        self::assertTrue($left[0]['current']);
        self::assertNull($this->devices->findActiveBySelector(str_repeat('b', 24)));
        self::assertNotNull($laptop);
    }

    public function testWrongCurrentPasswordIsThrottled(): void
    {
        $s = $this->service();
        $last = null;
        for ($i = 0; $i < 6; $i++) {
            $last = $s->changePin($this->user, 'yanlis-' . $i, '5678', '5678');
        }
        self::assertSame('security.error.locked', $last['error']);
        self::assertGreaterThan(0, $last['seconds']);
        self::assertSame('security.error.locked', $s->changePin($this->user, 'eski-sifre-123', '5678', '5678')['error'], 'Even the right password waits.');
    }

    public function testChangePinAndForgetDevice(): void
    {
        $uid = (int) $this->user['id'];
        $this->db->execute('UPDATE users SET pin_failures = 3 WHERE id = ?', [$uid]);
        $s = $this->service();
        self::assertSame('security.error.pin', $s->changePin($this->user, 'eski-sifre-123', '12a4', '12a4')['error']);
        self::assertSame('security.error.mismatch', $s->changePin($this->user, 'eski-sifre-123', '5678', '5679')['error']);
        self::assertNull($s->changePin($this->user, 'eski-sifre-123', '5678', '5678')['error']);
        $fresh = (array) $this->users->find($uid);
        self::assertTrue(Passwords::verify('5678', (string) $fresh['pin_hash']));
        self::assertSame(0, (int) $fresh['pin_failures']);

        $here = $this->devices->create($uid, str_repeat('c', 24), str_repeat('2', 64), 'Android · Chrome');
        $other = $this->devices->create($uid, str_repeat('d', 24), str_repeat('3', 64), 'iPad · Safari');
        self::assertFalse($s->forget($this->user, $here, $here), 'This device signs out with "Sign out".');
        self::assertTrue($s->forget($this->user, $other, $here));
        self::assertFalse($s->forget($this->user, $other, $here), 'Already forgotten.');
        $stranger = $this->users->create(['name' => null, 'email' => 'baska@example.com', 'password_hash' => 'x', 'pin_hash' => 'x', 'locale' => 'tr', 'timezone' => 'Europe/Istanbul']);
        $theirs = $this->devices->create($stranger, str_repeat('e', 24), str_repeat('4', 64), 'Mac · Safari');
        self::assertFalse($s->forget($this->user, $theirs, $here), 'Only own devices.');
    }

    public function testLogRedaction(): void
    {
        self::assertSame("1062 Duplicate entry '[value]' for key 'uq'", Logger::redact("1062 Duplicate entry 'ornek@example.com' for key 'uq'"));
        self::assertSame('send to [email] failed', Logger::redact('send to kisi.adi+test@posta.example.org failed'));
    }
}
