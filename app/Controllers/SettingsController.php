<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Version;
use App\Support\View;

/**
 * Settings hub. v0.2.0: medication link, lock and sign-out; the full settings
 * screen (SPEC §4 #8) grows with later milestones.
 */
final class SettingsController
{
    public function index(Request $request): Response
    {
        return Response::html(View::render('settings/index', [
            'title' => t('nav.settings'),
            'user' => Kernel::auth()->user(),
            'version' => Version::current(),
            'nav' => 'settings',
        ]));
    }
}
