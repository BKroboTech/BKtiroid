<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Services\DoctorService;
use App\Support\App;
use App\Support\I18n;
use App\Support\LocalTime;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

/**
 * Read-only doctor view behind a time-limited link: /s/{token} (F29, SPEC §10.4).
 * No PIN, no access to the rest of the app; only this view and its documents.
 */
final class ShareController
{
    public function show(Request $request): Response
    {
        $token = (string) $request->param('token');
        $service = DoctorService::make();
        $res = $service->resolveShare($token, true);
        $user = $res['status'] === 'ok' ? (new UserRepository(App::db()))->find((int) $res['link']['user_id']) : null;
        if ($user === null) {
            return $this->gone($res['status'] === 'gone' ? 410 : 404);
        }
        if (I18n::isSupported((string) ($user['locale'] ?? ''))) {
            App::i18n()->setLocale((string) $user['locale']);
        }

        return self::private(Response::html(View::render('doctor/shared', [
            'title' => t('share.view_title'),
            'd' => $service->page($user, DoctorService::period($request->query('days'))),
            'token' => $token,
            'expires' => LocalTime::fromUtc((string) $res['link']['expires_at'], (string) $user['timezone']),
        ], 'layouts/minimal')));
    }

    public function file(Request $request): Response
    {
        $service = DoctorService::make();
        $res = $service->resolveShare((string) $request->param('token'), false);
        $user = $res['status'] === 'ok' ? (new UserRepository(App::db()))->find((int) $res['link']['user_id']) : null;
        if ($user === null) {
            return $this->gone($res['status'] === 'gone' ? 410 : 404);
        }
        $id = (string) $request->param('id');
        $found = ctype_digit($id) ? $service->labs()->attachmentFile($user, (int) $id) : null;
        if ($found === null) {
            return $this->gone(404);
        }

        return LabController::fileResponse($found, false);
    }

    private function gone(int $status): Response
    {
        return self::private(Response::html(View::render('doctor/gone', [
            'title' => t($status === 410 ? 'share.gone.title' : 'share.missing.title'),
            'status' => $status,
        ], 'layouts/minimal'), $status));
    }

    private static function private(Response $response): Response
    {
        return $response
            ->withHeader('X-Robots-Tag', 'noindex, nofollow')
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('Referrer-Policy', 'no-referrer');
    }
}
