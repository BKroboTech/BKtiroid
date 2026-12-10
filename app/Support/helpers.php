<?php

declare(strict_types=1);

use App\Support\App;
use App\Support\Csrf;
use App\Support\Paths;
use App\Support\Version;

/**
 * Template helpers. Always escape output with e().
 */

if (!function_exists('e')) {
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('t')) {
    /** @param array<string, string|int|float> $params */
    function t(string $key, array $params = []): string
    {
        return App::i18n()->t($key, $params);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('asset')) {
    /** Public asset URL with a cache-busting version parameter. */
    function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/') . '?v=' . rawurlencode(Version::current());
    }
}

if (!function_exists('icon')) {
    /** Inline line-style SVG icon from app/Views/icons/{name}.svg (trusted, repository files only). */
    function icon(string $name, string $class = 'icon'): string
    {
        if (preg_match('/^[a-z0-9\-]+$/', $name) !== 1) {
            return '';
        }
        $file = Paths::root('app/Views/icons/' . $name . '.svg');
        if (!is_file($file)) {
            return '';
        }
        $svg = trim((string) file_get_contents($file));

        return (string) preg_replace('/^<svg\b/', '<svg class="' . e($class) . '" aria-hidden="true" focusable="false"', $svg, 1);
    }
}

if (!function_exists('format_date')) {
    /**
     * Localised date from "Y-m-d" using lang patterns:
     * 'long' → "Çarşamba, 9 Aralık", 'short' → "9 Aralık", 'full' → "9 Aralık 2026".
     */
    function format_date(string $ymd, string $style = 'full'): string
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd);
        if ($d === false) {
            return $ymd;
        }

        return t('date.format.' . (in_array($style, ['long', 'short'], true) ? $style : 'full'), [
            'weekday' => t('date.weekday.' . $d->format('N')),
            'day' => $d->format('j'),
            'month' => t('date.month.' . $d->format('n')),
            'year' => $d->format('Y'),
        ]);
    }
}

if (!function_exists('mcg')) {
    /** Dose label, e.g. "200 mcg". */
    function mcg(int $ug): string
    {
        return t('dose.mcg', ['value' => $ug]);
    }
}

if (!function_exists('money')) {
    /**
     * Localised price, e.g. "₺84,90" (TR), "84,90 ₺" (DE), "₺84.90" (EN).
     * Separators and the pattern come from the lang file.
     */
    function money(string|float $amount, string $currency): string
    {
        $symbols = ['TRY' => '₺', 'EUR' => '€', 'USD' => '$', 'GBP' => '£'];
        $value = number_format((float) $amount, 2, t('number.decimal'), t('number.thousands'));

        return t('money.format', ['symbol' => $symbols[$currency] ?? $currency, 'amount' => $value]);
    }
}

if (!function_exists('lab_name')) {
    /**
     * Display name of a lab test: catalog tests from the lang file, custom tests as typed.
     *
     * @param array<string, mixed> $test
     */
    function lab_name(array $test, bool $short = false): string
    {
        if (($test['code'] ?? null) !== null) {
            return t(($short ? 'lab.test_short.' : 'lab.test.') . $test['code']);
        }

        return (string) ($test['name'] ?? '');
    }
}

if (!function_exists('num')) {
    /** Number with the language's decimal separator, trailing zeros removed: 4.80 → "4,8". */
    function num(float $value, int $decimals = 2): string
    {
        return \App\Services\LabRules::format($value, $decimals, t('number.decimal'));
    }
}
