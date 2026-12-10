<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\App;
use App\Support\Database;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\Version;
use App\Support\View;

/**
 * Settings hub (SPEC §4 #8): links to the settings screens, theme (F34), lock and sign-out.
 */
final class SettingsController
{
    public const THEMES = ['auto', 'light', 'dark'];

    public function index(Request $request): Response
    {
        return Response::html(View::render('settings/index', [
            'title' => t('nav.settings'),
            'user' => Kernel::auth()->user(),
            'version' => Version::current(),
            'flash' => Session::flash('settings'),
            'nav' => 'settings',
        ]));
    }

    /** F34 — Automatic / Light / Dark, stored on the account. */
    public function theme(Request $request): Response
    {
        $theme = (string) $request->input('theme');
        $user = Kernel::auth()->user();
        if ($user !== null && in_array($theme, self::THEMES, true)) {
            App::db()->execute('UPDATE users SET theme = ?, updated_at = ? WHERE id = ?', [$theme, Database::now(), (int) $user['id']]);
            Session::flash('settings', 'settings.theme.saved');
        }

        return Response::redirect('/settings');
    }
}
