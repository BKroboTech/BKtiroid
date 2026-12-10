<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NotificationFactory;
use App\Services\NotificationService;
use App\Support\App;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\Session;
use App\Support\View;

/**
 * Settings › Reminders and notifications (F05–F08, SPEC §4 #8, §9).
 */
final class NotificationController
{
    public function index(Request $request): Response
    {
        $user = $this->user();
        $service = $this->service();
        $values = $_SESSION['notify_form'] ?? null;
        unset($_SESSION['notify_form']);

        return Response::html(View::render('settings/notifications', [
            'title' => t('notify.title'),
            'user' => $user,
            'settings' => is_array($values) ? $values + $service->settings($user) : $service->settings($user),
            'configured' => $service->pushConfigured(),
            'vapid' => (string) App::config()->get('push.vapid_public', ''),
            'devices' => $service->subscriptions($user),
            'shortcut' => $service->shortcutToken($user),
            'shortcutUrl' => Session::flash('shortcut_url'),
            'flash' => Session::flash('notify'),
            'error' => Session::flash('notify_error'),
            'nav' => 'settings',
        ]));
    }

    public function save(Request $request): Response
    {
        $in = [];
        foreach (['reminder_time', 'final_alert_time', 'snooze_minutes', 'breakfast_wait_minutes', 'breakfast_timer_enabled'] as $k) {
            $in[$k] = (string) ($request->input($k) ?? '');
        }
        $error = $this->service()->saveSettings($this->user(), $in);
        if ($error !== null) {
            $in['breakfast_timer_enabled'] = $in['breakfast_timer_enabled'] === '1';
            $_SESSION['notify_form'] = $in;
            Session::flash('notify_error', $error);
        } else {
            Session::flash('notify', 'notify.flash.saved');
        }

        return Response::redirect('/settings/notifications');
    }

    public function test(Request $request): Response
    {
        $count = $this->service()->sendTest($this->user());
        if ($count === null) {
            Session::flash('notify_error', 'notify.error.no_devices');
        } elseif ($count === 0) {
            Session::flash('notify_error', 'notify.error.test_failed');
        } else {
            Session::flash('notify', 'notify.flash.test_sent');
        }

        return Response::redirect('/settings/notifications');
    }

    /** Called by push.js after the browser subscribed (form-encoded, CSRF-protected). */
    public function subscribe(Request $request): Response
    {
        $error = $this->service()->subscribe(
            $this->user(),
            (string) ($request->input('endpoint') ?? ''),
            (string) ($request->input('p256dh') ?? ''),
            (string) ($request->input('auth') ?? ''),
            $request->userAgent()
        );

        return Response::json(['ok' => $error === null, 'error' => $error === null ? null : t($error)], $error === null ? 200 : 422);
    }

    public function unsubscribe(Request $request): Response
    {
        $this->service()->unsubscribe($this->user(), (string) ($request->input('endpoint') ?? ''));

        return Response::json(['ok' => true]);
    }

    public function deleteDevice(Request $request): Response
    {
        if ($this->service()->deleteSubscription($this->user(), (int) $request->param('id'))) {
            Session::flash('notify', 'notify.flash.device_removed');
        }

        return Response::redirect('/settings/notifications');
    }

    public function regenerateShortcut(Request $request): Response
    {
        $token = $this->service()->regenerateShortcut($this->user());
        // Shown once: only the hash is stored (SPEC §10).
        Session::flash('shortcut_url', $this->baseUrl($request) . '/api/shortcut/status?t=' . $token);

        return Response::redirect('/settings/notifications#shortcut');
    }

    public function revokeShortcut(Request $request): Response
    {
        $this->service()->revokeShortcut($this->user());
        Session::flash('notify', 'notify.flash.shortcut_revoked');

        return Response::redirect('/settings/notifications#shortcut');
    }

    private function baseUrl(Request $request): string
    {
        $configured = rtrim((string) App::config()->get('app.url', ''), '/');

        return $configured !== '' && $configured !== 'https://example.com' ? $configured : $request->baseUrl();
    }

    /** @return array<string, mixed> */
    private function user(): array
    {
        return (array) Kernel::auth()->user();
    }

    private function service(): NotificationService
    {
        return NotificationFactory::make();
    }
}
