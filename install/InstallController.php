<?php

declare(strict_types=1);

namespace Installer;

use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;
use App\Services\Mailer;
use App\Support\App;
use App\Support\Csrf;
use App\Support\Database;
use App\Support\I18n;
use App\Support\Kernel;
use App\Support\Logger;
use App\Support\Migrator;
use App\Support\Passwords;
use App\Support\Paths;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\Vapid;
use App\Support\Version;
use App\Support\View;
use DateTimeZone;
use PDOException;
use Throwable;

/**
 * F37 — installation wizard (SPEC §12.1). Reachable only while the app is not
 * installed; on completion it writes config/config.php and config/install.lock.
 *
 * Progress lives in the session; secrets entered here (DB/SMTP passwords) are
 * kept only until the configuration file is written.
 */
final class InstallController
{
    public const STEPS = 8;

    /** Step URLs: /setup/{n}. Not /install/{n}: some hosting firewalls block every /install/ URL. */
    private const PATH = '/setup/';
    private const STATE = 'install';

    public function handle(Request $request): Response
    {
        $done = (int) ($this->state()['done'] ?? 0);
        $next = min($done + 1, self::STEPS);

        if (preg_match('#^/setup/(\d)$#', $request->path(), $m) !== 1) {
            return Response::redirect(self::PATH . $next);
        }
        $step = (int) $m[1];
        if ($step < 1 || $step > self::STEPS || $step > $next) {
            return Response::redirect(self::PATH . $next);
        }
        if (!in_array($request->method(), ['GET', 'HEAD', 'POST'], true)) {
            return Response::text('Method Not Allowed', 405);
        }
        if ($request->isPost() && !Csrf::verify($request->input(Csrf::FIELD))) {
            Session::flash('error', t('error.419.message'));

            return Response::redirect(self::PATH . $step);
        }

        return $this->{'step' . $step}($request);
    }

    // ---------------------------------------------------------------- 1. Environment

    private function step1(Request $request): Response
    {
        $checks = Requirements::check($request);
        if ($request->isPost()) {
            if (!Requirements::passes($checks)) {
                return $this->back(1, t('install.env.blocked'));
            }

            return $this->complete(1);
        }

        return $this->render(1, ['checks' => $checks, 'canContinue' => Requirements::passes($checks)]);
    }

    // ---------------------------------------------------------------- 2. Database

    private function step2(Request $request): Response
    {
        $saved = $this->state()['db'] ?? [];
        if (!$request->isPost()) {
            return $this->render(2, [
                'db' => [
                    'host' => $saved['host'] ?? 'localhost',
                    'port' => (string) ($saved['port'] ?? '3306'),
                    'database' => $saved['database'] ?? '',
                    'username' => $saved['username'] ?? '',
                ],
                'hasPassword' => isset($saved['password']) && $saved['password'] !== '',
                'migrated' => $this->state()['migrated'] ?? [],
            ]);
        }

        $db = [
            'host' => trim((string) $request->input('host', 'localhost')),
            'port' => (int) $request->input('port', '3306'),
            'database' => trim((string) $request->input('database', '')),
            'username' => trim((string) $request->input('username', '')),
            'password' => (string) $request->input('password', ''),
            'charset' => 'utf8mb4',
        ];
        if ($db['password'] === '' && $request->input('keep_password') === '1') {
            $db['password'] = (string) ($saved['password'] ?? '');
        }
        // Remember what was typed so the form is refilled after an error.
        $this->put('db', $db);
        if ($db['host'] === '' || $db['database'] === '' || $db['username'] === '' || $db['port'] < 1 || $db['port'] > 65535) {
            return $this->back(2, t('install.db.required'));
        }

        try {
            $conn = Database::connect($db);
            $hasUsers = (int) $conn->scalar(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'"
            ) > 0;
            if ($hasUsers && (int) $conn->scalar('SELECT COUNT(*) FROM users') > 0) {
                return $this->back(2, t('install.db.not_empty'));
            }
            $applied = (new Migrator($conn, Paths::root('database/migrations')))->migrate();
        } catch (PDOException $e) {
            Logger::warning('Installer DB connection failed', ['code' => $e->getCode()]);

            return $this->back(2, $this->dbErrorMessage($e));
        }

        $this->put('migrated', $applied);

        return $this->complete(2, t('install.db.success', ['count' => count($applied)]));
    }

    private function dbErrorMessage(PDOException $e): string
    {
        $code = (int) ($e->errorInfo[1] ?? $e->getCode());

        return match ($code) {
            1045 => t('install.db.error.access'),
            1049 => t('install.db.error.unknown_db'),
            2002, 2003, 2005 => t('install.db.error.connect'),
            default => t('install.db.error.generic', ['code' => (string) $code]),
        };
    }

    // ---------------------------------------------------------------- 3. Application

    private function step3(Request $request): Response
    {
        $saved = $this->state()['app'] ?? [];
        if (!$request->isPost()) {
            return $this->render(3, [
                'app' => [
                    'url' => $saved['url'] ?? $request->baseUrl(),
                    'locale' => $saved['locale'] ?? App::i18n()->locale(),
                    'timezone' => $saved['timezone'] ?? 'Europe/Istanbul',
                ],
                'locales' => I18n::LOCALES,
                'timezones' => DateTimeZone::listIdentifiers(),
                'isHttps' => $request->isHttps(),
            ]);
        }

        $url = rtrim(trim((string) $request->input('url', '')), '/');
        $locale = (string) $request->input('locale', 'tr');
        $timezone = (string) $request->input('timezone', 'Europe/Istanbul');
        $this->put('app', ['url' => $url, 'locale' => $locale, 'timezone' => $timezone]);
        $parts = parse_url($url);
        $validUrl = filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            && ($parts['path'] ?? '') === ''
            && !isset($parts['query'], $parts['fragment'], $parts['user']);
        if (!$validUrl) {
            return $this->back(3, t('install.app.invalid_url'));
        }
        if (!I18n::isSupported($locale) || !in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return $this->back(3, t('install.app.invalid'));
        }
        $this->put('app', ['url' => $url, 'locale' => $locale, 'timezone' => $timezone]);
        App::i18n()->setLocale($locale);
        setcookie(Kernel::LANG_COOKIE, $locale, [
            'expires' => time() + 365 * 86400,
            'path' => '/',
            'secure' => $request->isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        return $this->complete(3);
    }

    // ---------------------------------------------------------------- 4. User

    private function step4(Request $request): Response
    {
        $saved = $this->state()['user'] ?? [];
        if (!$request->isPost()) {
            return $this->render(4, [
                'user' => ['name' => $saved['name'] ?? '', 'email' => $saved['email'] ?? ''],
                'minPassword' => Passwords::MIN_PASSWORD_LENGTH,
            ]);
        }

        $name = trim((string) $request->input('name', ''));
        $email = UserRepository::normalizeEmail((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $pin = (string) $request->input('pin', '');
        $errors = [];
        if (mb_strlen($name) > 120) {
            $errors[] = t('install.user.error.name');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = t('install.user.error.email');
        }
        if (!Passwords::isValidPassword($password)) {
            $errors[] = t('install.user.error.password', ['min' => Passwords::MIN_PASSWORD_LENGTH]);
        } elseif ($password !== (string) $request->input('password_confirm', '')) {
            $errors[] = t('install.user.error.password_match');
        }
        if (!Passwords::isValidPin($pin)) {
            $errors[] = t('install.user.error.pin');
        } elseif ($pin !== (string) $request->input('pin_confirm', '')) {
            $errors[] = t('install.user.error.pin_match');
        }
        if ($errors !== []) {
            // Keep the typed name/email for the form; keep hashes from an earlier successful submit.
            $this->put('user', array_merge($saved, ['name' => $name, 'email' => $email]));

            return $this->back(4, implode(' ', $errors));
        }

        $this->put('user', [
            'name' => $name === '' ? null : $name,
            'email' => $email,
            'password_hash' => Passwords::hash($password),
            'pin_hash' => Passwords::hash($pin),
        ]);

        return $this->complete(4);
    }

    // ---------------------------------------------------------------- 5. E-mail

    private function step5(Request $request): Response
    {
        $host = (string) (parse_url((string) ($this->state()['app']['url'] ?? ''), PHP_URL_HOST) ?: $request->host());
        $saved = $this->state()['mail'] ?? [];
        if (!$request->isPost()) {
            return $this->render(5, [
                'mail' => [
                    'transport' => $saved['transport'] ?? 'mail',
                    'from_email' => $saved['from_email'] ?? self::defaultFrom($host),
                    'smtp_host' => $saved['smtp']['host'] ?? '',
                    'smtp_port' => (string) ($saved['smtp']['port'] ?? '587'),
                    'smtp_username' => $saved['smtp']['username'] ?? '',
                    'smtp_encryption' => $saved['smtp']['encryption'] ?? 'tls',
                ],
                'to' => (string) ($this->state()['user']['email'] ?? ''),
            ]);
        }

        $transport = $request->input('transport') === 'smtp' ? 'smtp' : 'mail';
        $encryption = (string) $request->input('smtp_encryption', 'tls');
        $smtpPassword = (string) $request->input('smtp_password', '');
        if ($smtpPassword === '' && $request->input('keep_smtp_password') === '1') {
            $smtpPassword = (string) ($saved['smtp']['password'] ?? '');
        }
        $mail = [
            'transport' => $transport,
            'from_email' => trim((string) $request->input('from_email', '')),
            'from_name' => 'BKtiroid',
            'smtp' => [
                'host' => trim((string) $request->input('smtp_host', '')),
                'port' => (int) $request->input('smtp_port', '587'),
                'username' => trim((string) $request->input('smtp_username', '')),
                'password' => $smtpPassword,
                'encryption' => in_array($encryption, ['tls', 'ssl', 'none'], true) ? $encryption : 'tls',
            ],
        ];
        if (filter_var($mail['from_email'], FILTER_VALIDATE_EMAIL) === false) {
            $mail['from_email'] = self::defaultFrom($host);
        }
        $this->put('mail', $mail);

        if ($request->input('action') === 'skip') {
            return $this->complete(5, t('install.mail.skipped'));
        }
        if ($transport === 'smtp' && $mail['smtp']['host'] === '') {
            return $this->back(5, t('install.mail.error.host'));
        }
        $to = (string) ($this->state()['user']['email'] ?? '');
        try {
            (new Mailer($mail))->sendText($to, t('install.mail.test_subject'), t('install.mail.test_body'));
        } catch (Throwable $e) {
            Logger::warning('Installer test e-mail failed', ['error' => $e->getMessage()]);

            return $this->back(5, t('install.mail.error.send'));
        }

        return $this->complete(5, t('install.mail.sent', ['email' => $to]));
    }

    /** no-reply@<host>, or a placeholder when the host is not a valid mail domain (e.g. localhost). */
    private static function defaultFrom(string $host): string
    {
        $candidate = 'no-reply@' . $host;

        return filter_var($candidate, FILTER_VALIDATE_EMAIL) !== false ? $candidate : 'no-reply@example.com';
    }

    // ---------------------------------------------------------------- 6. Push keys

    private function step6(Request $request): Response
    {
        $vapid = $this->state()['vapid'] ?? null;
        $error = null;
        if ($vapid === null) {
            try {
                $vapid = Vapid::generate();
                $this->put('vapid', $vapid);
            } catch (Throwable $e) {
                Logger::warning('VAPID generation failed', ['error' => $e->getMessage()]);
                $error = t('install.push.error');
            }
        }
        if ($request->isPost()) {
            return $this->complete(6);
        }

        return $this->render(6, ['publicKey' => $vapid['public'] ?? null, 'pushError' => $error]);
    }

    // ---------------------------------------------------------------- 7. Cron

    private function step7(Request $request): Response
    {
        $token = $this->state()['cron_token'] ?? null;
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(24));
            $this->put('cron_token', $token);
        }
        if ($request->isPost()) {
            return $this->complete(7);
        }
        $url = (string) ($this->state()['app']['url'] ?? $request->baseUrl());

        return $this->render(7, [
            'cronLine' => '*/15 * * * * php ' . str_replace('\\', '/', Paths::root('cron/run.php')) . ' >/dev/null 2>&1',
            'cronUrl' => $url . '/cron/run?token=' . $token,
        ]);
    }

    // ---------------------------------------------------------------- 8. Finish

    private function step8(Request $request): Response
    {
        $state = $this->state();
        if (!$request->isPost()) {
            return $this->render(8, [
                'summary' => [
                    'url' => $state['app']['url'] ?? '',
                    'locale' => $state['app']['locale'] ?? '',
                    'timezone' => $state['app']['timezone'] ?? '',
                    'database' => ($state['db']['database'] ?? '') . ' @ ' . ($state['db']['host'] ?? ''),
                    'email' => $state['user']['email'] ?? '',
                    'mail' => ($state['mail']['transport'] ?? 'mail') === 'smtp' ? 'SMTP' : 'mail()',
                    'push' => isset($state['vapid']['public']),
                ],
            ]);
        }

        foreach (['db', 'app', 'user', 'cron_token'] as $required) {
            if (empty($state[$required])) {
                return $this->back(8, t('install.finish.incomplete'));
            }
        }
        $app = $state['app'];
        $config = [
            'app' => [
                'url' => $app['url'],
                'key' => base64_encode(random_bytes(32)),
                'locale' => $app['locale'],
                'timezone' => $app['timezone'],
                'debug' => false,
            ],
            'db' => $state['db'],
            'mail' => $state['mail'] ?? [
                'transport' => 'mail',
                'from_email' => self::defaultFrom((string) parse_url($app['url'], PHP_URL_HOST)),
                'from_name' => 'BKtiroid',
                'smtp' => ['host' => '', 'port' => 587, 'username' => '', 'password' => '', 'encryption' => 'tls'],
            ],
            'push' => [
                'vapid_public' => $state['vapid']['public'] ?? '',
                'vapid_private' => $state['vapid']['private'] ?? '',
                'vapid_subject' => 'mailto:' . $state['user']['email'],
            ],
            'cron' => ['token' => $state['cron_token']],
            'uploads' => ['max_bytes' => 10 * 1024 * 1024],
        ];

        try {
            // 1) config first: if the user insert fails, re-running the wizard overwrites it.
            ConfigWriter::write(Paths::configFile(), $config);

            // 2) user + default settings
            $db = Database::connect($state['db']);
            (new Migrator($db, Paths::root('database/migrations')))->migrate();
            $users = new UserRepository($db);
            if ($users->count() > 0) {
                return $this->back(8, t('install.db.not_empty'));
            }
            $userId = $users->create([
                'name' => $state['user']['name'],
                'email' => $state['user']['email'],
                'password_hash' => $state['user']['password_hash'],
                'pin_hash' => $state['user']['pin_hash'],
                'locale' => $app['locale'],
                'timezone' => $app['timezone'],
            ]);
            (new SettingsRepository($db))->seedDefaults($userId);

            // 3) lock the installer
            $lock = 'installed_at=' . gmdate('Y-m-d\TH:i:s\Z') . "\nversion=" . Version::current() . "\n";
            if (@file_put_contents(Paths::installLock(), $lock, LOCK_EX) === false) {
                throw new \RuntimeException('Cannot write install.lock');
            }
        } catch (Throwable $e) {
            Logger::error('Installation failed: ' . $e->getMessage());

            return $this->back(8, t('install.finish.error'));
        }

        unset($_SESSION[self::STATE]);
        Session::regenerate();
        Session::flash('notice', t('install.finish.done'));
        Logger::info('Installation completed', ['version' => Version::current()]);

        return Response::redirect('/login');
    }

    // ---------------------------------------------------------------- helpers

    /** @return array<string, mixed> */
    private function state(): array
    {
        $state = $_SESSION[self::STATE] ?? [];

        return is_array($state) ? $state : [];
    }

    private function put(string $key, mixed $value): void
    {
        $_SESSION[self::STATE][$key] = $value;
    }

    private function complete(int $step, ?string $notice = null): Response
    {
        $done = (int) ($this->state()['done'] ?? 0);
        $this->put('done', max($done, $step));
        if ($notice !== null) {
            Session::flash('notice', $notice);
        }

        return Response::redirect(self::PATH . min($step + 1, self::STEPS));
    }

    private function back(int $step, string $error): Response
    {
        Session::flash('error', $error);

        return Response::redirect(self::PATH . $step);
    }

    /** @param array<string, mixed> $data */
    private function render(int $step, array $data): Response
    {
        $html = View::render('install:step' . $step, $data + [
            'step' => $step,
            'steps' => self::STEPS,
            'title' => t('install.step' . $step . '.title'),
            'error' => Session::flash('error'),
            'notice' => Session::flash('notice'),
        ], 'install:layout');

        return Response::html($html)->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
