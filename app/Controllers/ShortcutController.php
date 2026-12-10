<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Services\NotificationFactory;
use App\Support\App;
use App\Support\Request;
use App\Support\Response;

/**
 * GET /api/shortcut/status?t=… for the iPhone Shortcuts automation (F08, SPEC §9.3).
 * Read-only, token-authenticated, no personal data in the response.
 */
final class ShortcutController
{
    public function status(Request $request): Response
    {
        $service = NotificationFactory::make();
        $userId = $service->shortcutUser((string) ($request->query('t') ?? ''));
        $user = $userId === null ? null : (new UserRepository(App::db()))->find($userId);
        if ($user === null) {
            return Response::json(['error' => 'invalid_token'], 403)
                ->withHeader('Cache-Control', 'no-store')
                ->withHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        return Response::json($service->status($user))
            ->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
