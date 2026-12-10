<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\DeviceRepository;
use App\Repositories\UserRepository;
use App\Services\SecurityService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Settings › Security: password, PIN and remembered devices (SPEC §10.2).
 */
final class SecurityController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $tz = (string) $user['timezone'];
        $devices = array_map(static function (array $d) use ($tz): array {
            $d['seen_local'] = $d['last_seen_at'] === null ? null : LocalTime::fromUtc((string) $d['last_seen_at'], $tz);
            $d['added_local'] = LocalTime::fromUtc((string) $d['created_at'], $tz);

            return $d;
        }, $this->service()->devices($user, $this->currentDevice($request)));

        return Response::html(View::render('settings/security', [
            'title' => t('security.title'),
            'user' => $user,
            'devices' => $devices,
            'flash' => Session::flash('security'),
            'flashParams' => Session::flash('security_params'),
            'error' => Session::flash('security_error'),
            'nav' => 'settings',
        ]));
    }

    public function password(Request $request): Response
    {
        $res = $this->service()->changePassword(
            $this->user(),
            (string) $request->input('current'),
            (string) $request->input('password'),
            (string) $request->input('password_confirm'),
            $this->currentDevice($request)
        );
        if ($res['error'] !== null) {
            return $this->fail($res);
        }
        Session::flash('security_params', json_encode(['count' => $res['revoked'] ?? 0]));

        return $this->back('security.flash.password');
    }

    public function pin(Request $request): Response
    {
        $res = $this->service()->changePin($this->user(), (string) $request->input('current'), (string) $request->input('pin'), (string) $request->input('pin_confirm'));

        return $res['error'] !== null ? $this->fail($res) : $this->back('security.flash.pin');
    }

    public function forget(Request $request): Response
    {
        if ($this->service()->forget($this->user(), (int) $request->param('id'), $this->currentDevice($request))) {
            return $this->back('security.flash.forgotten');
        }

        return Response::redirect('/settings/security');
    }

    /** @param array{error: string|null, seconds?: int} $res */
    private function fail(array $res): Response
    {
        Session::flash('security_error', (string) $res['error']);
        Session::flash('security_params', json_encode(['seconds' => $res['seconds'] ?? 0]));

        return Response::redirect('/settings/security');
    }

    private function back(string $key): Response
    {
        Session::flash('security', $key);

        return Response::redirect('/settings/security');
    }

    private function currentDevice(Request $request): ?int
    {
        $device = Kernel::auth()->device($request);

        return $device === null ? null : (int) $device['id'];
    }

    private function service(): SecurityService
    {
        $db = App::db();

        return new SecurityService(new UserRepository($db), new DeviceRepository($db));
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }
}
