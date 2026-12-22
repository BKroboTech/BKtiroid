<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\LoginThrottle;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\SignInPrefs;
use App\Support\View;

/**
 * F30 — sign-in with password (new device) and PIN (remembered device).
 */
final class AuthController
{
    public function showLogin(Request $request): Response
    {
        return Response::html(View::render('auth/login', [
            'title' => t('auth.login.title'),
            'error' => Session::flash('error'),
            'notice' => Session::flash('notice'),
            'email' => Session::flash('email') ?? '',
            'theme' => SignInPrefs::current('theme', $request, Kernel::deviceUser($request)),
        ], 'layouts/auth'));
    }

    public function login(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $result = Kernel::auth()->attemptPassword($email, $password, $request);

        if ($result['status'] === AuthService::OK) {
            return Response::redirect('/');
        }
        Session::flash('email', $email);
        Session::flash('error', $result['status'] === AuthService::LOCKED
            ? t('auth.locked', ['seconds' => $result['seconds'] ?? 0])
            : t('auth.login.invalid'));

        return Response::redirect('/login');
    }

    public function showPin(Request $request): Response
    {
        $device = Kernel::auth()->device($request);
        $user = $device !== null ? (new UserRepository(App::db()))->find((int) $device['user_id']) : null;
        if ($user === null || LoginThrottle::pinRequiresPassword((int) $user['pin_failures'])) {
            Session::flash('notice', t('auth.pin.password_required'));

            return Response::redirect('/login');
        }

        return Response::html(View::render('auth/pin', [
            'title' => t('auth.pin.title'),
            'error' => Session::flash('error'),
            'theme' => SignInPrefs::current('theme', $request, $user),
        ], 'layouts/auth'));
    }

    public function pin(Request $request): Response
    {
        $auth = Kernel::auth();
        $device = $auth->device($request);
        if ($device === null) {
            return Response::redirect('/login');
        }
        $result = $auth->attemptPin($device, (string) $request->input('pin', ''));

        return match ($result['status']) {
            AuthService::OK => Response::redirect('/'),
            AuthService::PASSWORD_REQUIRED => $this->toLogin(t('auth.pin.password_required')),
            AuthService::LOCKED => $this->backToPin(t('auth.locked', ['seconds' => $result['seconds'] ?? 0])),
            default => $this->backToPin(t('auth.pin.invalid')),
        };
    }

    public function lock(Request $request): Response
    {
        Kernel::auth()->lock();

        return Response::redirect('/pin');
    }

    public function logout(Request $request): Response
    {
        Kernel::auth()->forgetDevice($request);
        Session::start($request->isHttps());
        Session::flash('notice', t('auth.logout.done'));

        return Response::redirect('/login');
    }

    /** F35 — language on the sign-in and PIN screens (v1.2.0). */
    public function language(Request $request): Response
    {
        SignInPrefs::choose('locale', (string) $request->input('locale'), $request);

        return Response::redirect(SettingsController::backPath($request) ?? '/login');
    }

    /** F34 — theme on the sign-in and PIN screens (v1.2.0); JSON when the script applies it in place. */
    public function theme(Request $request): Response
    {
        $theme = (string) $request->input('theme');
        $ok = SignInPrefs::choose('theme', $theme, $request);
        if (str_contains((string) $request->server('HTTP_ACCEPT'), 'application/json')) {
            return Response::json(['ok' => $ok, 'theme' => $ok ? $theme : null], $ok ? 200 : 422);
        }

        return Response::redirect(SettingsController::backPath($request) ?? '/login');
    }

    private function backToPin(string $message): Response
    {
        Session::flash('error', $message);

        return Response::redirect('/pin');
    }

    private function toLogin(string $message): Response
    {
        Session::flash('notice', $message);

        return Response::redirect('/login');
    }
}
