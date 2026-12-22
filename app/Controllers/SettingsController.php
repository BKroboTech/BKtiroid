<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\App;
use App\Support\Database;
use App\Support\I18n;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\SignInPrefs;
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

    /** F35 — language and time zone, stored on the account. */
    public function locale(Request $request): Response
    {
        $user = Kernel::auth()->user();
        $locale = (string) $request->input('locale');
        $zone = (string) $request->input('timezone');
        if ($user !== null && I18n::isSupported($locale) && in_array($zone, \DateTimeZone::listIdentifiers(), true)) {
            App::db()->execute('UPDATE users SET locale = ?, timezone = ?, updated_at = ? WHERE id = ?', [$locale, $zone, Database::now(), (int) $user['id']]);
            App::i18n()->setLocale($locale);
            SignInPrefs::remember('locale', $locale, $request);
            Session::flash('settings', 'settings.locale.saved');
        }

        return Response::redirect('/settings');
    }

    /**
     * F35 — language only, from the top bar (v1.1.0): the time zone stays as it is and the
     * user returns to the page they were on.
     */
    public function language(Request $request): Response
    {
        $user = Kernel::auth()->user();
        $locale = (string) $request->input('locale');
        if ($user !== null && I18n::isSupported($locale)) {
            App::db()->execute('UPDATE users SET locale = ?, updated_at = ? WHERE id = ?', [$locale, Database::now(), (int) $user['id']]);
            App::i18n()->setLocale($locale);
            SignInPrefs::remember('locale', $locale, $request);
        }

        return Response::redirect(self::backPath($request) ?? '/settings');
    }

    /**
     * F34 — Automatic / Light / Dark, stored on the account. The settings card posts without
     * "back" and returns to /settings; the top bar posts with "back", or asks for JSON when
     * its script applies the theme in place (v1.1.0).
     */
    public function theme(Request $request): Response
    {
        $theme = (string) $request->input('theme');
        $user = Kernel::auth()->user();
        $ok = $user !== null && in_array($theme, self::THEMES, true);
        if ($ok) {
            App::db()->execute('UPDATE users SET theme = ?, updated_at = ? WHERE id = ?', [$theme, Database::now(), (int) $user['id']]);
            SignInPrefs::remember('theme', $theme, $request);
        }
        if (str_contains((string) $request->server('HTTP_ACCEPT'), 'application/json')) {
            return Response::json(['ok' => $ok, 'theme' => $ok ? $theme : null], $ok ? 200 : 422);
        }
        $back = self::backPath($request);
        if ($ok && $back === null) {
            Session::flash('settings', 'settings.theme.saved');
        }

        return Response::redirect($back ?? '/settings');
    }

    /** A same-site path to return to ("/calendar?view=month"), never another host. */
    public static function backPath(Request $request): ?string
    {
        $back = (string) $request->input('back');
        if ($back === '' || strlen($back) > 512 || !preg_match('#^/(?![/\\\\])[^\s\x00-\x1f\x7f\\\\]*$#', $back)) {
            return null;
        }

        return $back;
    }
}
