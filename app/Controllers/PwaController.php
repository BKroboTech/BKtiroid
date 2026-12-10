<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\App;
use App\Support\I18n;
use App\Support\Kernel;
use App\Support\Request;
use App\Support\Response;
use App\Support\View;

/**
 * PWA pieces that depend on the language (F35, F36): the web app manifest and the
 * offline page the service worker shows when there is no network. Neither
 * contains personal data, so both are public.
 */
final class PwaController
{
    public function manifest(Request $request): Response
    {
        $this->locale($request);
        $shortcut = static fn (string $key, string $url): array => [
            'name' => t($key),
            'url' => $url,
            'icons' => [['src' => '/assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png']],
        ];
        $icons = [];
        foreach ([['icon-192.png', '192x192', 'any'], ['icon-512.png', '512x512', 'any'], ['icon.svg', 'any', 'any'],
            ['icon-maskable-192.png', '192x192', 'maskable'], ['icon-maskable-512.png', '512x512', 'maskable'], ['icon-maskable.svg', 'any', 'maskable']] as [$file, $size, $purpose]) {
            $icons[] = ['src' => '/assets/icons/' . $file, 'sizes' => $size, 'type' => str_ends_with($file, '.svg') ? 'image/svg+xml' : 'image/png', 'purpose' => $purpose];
        }
        $manifest = [
            'name' => 'BKtiroid',
            'short_name' => 'BKtiroid',
            'description' => t('app.tagline') . ' · ' . t('app.byline'),
            'lang' => App::i18n()->locale(),
            'dir' => 'ltr',
            'id' => '/',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => '#0B72B9',
            'background_color' => '#EEF5FB',
            'icons' => $icons,
            'shortcuts' => [
                $shortcut('nav.today', '/'),
                $shortcut('nav.calendar', '/calendar'),
                $shortcut('nav.labs', '/labs'),
                $shortcut('nav.doctor', '/doctor'),
            ],
        ];

        return new Response((string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function offline(Request $request): Response
    {
        $this->locale($request);

        return Response::html(View::render('pwa/offline', ['title' => t('offline.title')], 'layouts/minimal'))
            ->withHeader('Cache-Control', 'no-cache');
    }

    /** Signed-in user's language, else the language cookie (public routes skip this in Kernel). */
    private function locale(Request $request): void
    {
        $user = Kernel::auth()->user();
        $locale = $user['locale'] ?? $request->cookie(Kernel::LANG_COOKIE);
        if (I18n::isSupported(is_string($locale) ? $locale : null)) {
            App::i18n()->setLocale((string) $locale);
        }
    }
}
