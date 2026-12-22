<?php

declare(strict_types=1);

namespace App\Support;

use App\Repositories\DeviceRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use Installer\InstallController;
use Throwable;

/**
 * Request lifecycle: session → installer gate → routing → CSRF → access control
 * → controller → security headers. Errors are logged, never shown.
 */
final class Kernel
{
    public const LANG_COOKIE = 'bkt_lang';

    public function __construct(private Router $router)
    {
    }

    public function handle(Request $request): Response
    {
        App::setRequest($request);
        try {
            Session::start($request->isHttps());
            $response = $this->dispatch($request);
        } catch (Throwable $e) {
            Logger::error(get_class($e) . ': ' . $e->getMessage(), [
                'file' => basename($e->getFile()) . ':' . $e->getLine(),
                'path' => $request->path(),
            ]);
            $response = $this->error(500);
        }

        return SecurityHeaders::apply($response, $request->isHttps());
    }

    private function dispatch(Request $request): Response
    {
        $path = $request->path();
        // Wizard: /install is the entry, steps live under /setup/{n} because some hosting
        // firewalls block every URL that starts with /install/.
        $isInstallPath = $path === '/install' || str_starts_with($path, '/install/') || $path === '/setup' || str_starts_with($path, '/setup/');

        if (!Paths::isInstalled()) {
            $this->applyGuestLocale($request);
            if (!$isInstallPath) {
                return Response::redirect('/install');
            }

            return (new InstallController())->handle($request);
        }
        if ($isInstallPath) {
            return $this->error(404);
        }
        SchemaUpdater::ensureCurrent(static fn (): Database => App::db());

        $match = $this->router->match($request->method(), $path);
        if ($match['status'] === 404) {
            $this->applyGuestLocale($request);

            return $this->error(404);
        }
        if ($match['status'] === 405) {
            return $this->error(405)->withHeader('Allow', implode(', ', $match['allow'] ?? []));
        }

        $options = $match['options'] ?? [];
        $request = $request->withParams($match['params'] ?? []);
        App::setRequest($request);

        if ($request->isPost() && ($options['csrf'] ?? true) && !Csrf::verify($request->input(Csrf::FIELD))) {
            $this->applyGuestLocale($request);

            return $this->error(419);
        }

        $auth = self::auth();
        $access = $options['access'] ?? 'user';
        if ($access !== 'public') {
            $user = $auth->user();
            if ($user !== null) {
                App::i18n()->setLocale((string) $user['locale']);
            } else {
                $this->applyGuestLocale($request, self::deviceUser($request));
            }
            if ($access === 'user' && $user === null) {
                return Response::redirect($auth->device($request) !== null ? '/pin' : '/login');
            }
            if (in_array($access, ['guest', 'device'], true) && $user !== null) {
                return Response::redirect('/');
            }
            if ($access === 'device' && $auth->device($request) === null) {
                return Response::redirect('/login');
            }
        }

        $handler = $match['handler'] ?? null;
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $handler = [new $class(), $method];
        }

        $result = is_callable($handler) ? $handler($request) : null;

        return $result instanceof Response ? $result : $this->error(500);
    }

    public static function auth(): AuthService
    {
        $db = App::db();

        return new AuthService(new UserRepository($db), new DeviceRepository($db), new SettingsRepository($db));
    }

    /** @return array<string, mixed>|null account of this browser's remembered device; it is not signed in */
    public static function deviceUser(Request $request): ?array
    {
        $device = self::auth()->device($request);

        return $device !== null ? (new UserRepository(App::db()))->find((int) $device['user_id']) : null;
    }

    /** @param array<string, mixed>|null $deviceUser */
    private function applyGuestLocale(Request $request, ?array $deviceUser = null): void
    {
        $candidates = [
            $request->query('lang'),
            SignInPrefs::current('locale', $request, $deviceUser),
            (string) App::config()->get('app.locale', I18n::FALLBACK),
        ];
        foreach ($candidates as $locale) {
            if (I18n::isSupported($locale)) {
                App::i18n()->setLocale((string) $locale);
                break;
            }
        }
        $chosen = $request->query('lang');
        if (I18n::isSupported($chosen) && $chosen !== $request->cookie(self::LANG_COOKIE) && !headers_sent()) {
            setcookie(self::LANG_COOKIE, (string) $chosen, [
                'expires' => time() + 365 * 86400,
                'path' => '/',
                'secure' => $request->isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public function error(int $status): Response
    {
        $key = in_array($status, [404, 405, 419, 500], true) ? (string) $status : '500';
        try {
            $html = View::render('errors/error', [
                'title' => t('error.' . $key . '.title'),
                'message' => t('error.' . $key . '.message'),
                'status' => $status,
            ], 'layouts/minimal');
        } catch (Throwable $e) {
            Logger::error('Error page failed: ' . $e->getMessage());
            $html = '<!doctype html><title>Error</title><p>Error ' . $status . '</p>';
        }

        return Response::html($html, $status);
    }
}
