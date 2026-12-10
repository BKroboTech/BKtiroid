<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Paths;
use App\Support\View;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * PDF report (F28) with dompdf. Colors come from tokens.css (light theme), charts are
 * the same server-side SVG geometry as on screen, embedded as images. Uses the
 * bundled DejaVu Sans font (Turkish and German characters, no external requests).
 */
final class ReportPdf
{
    /** Chart width on the page; the full A4 content width (182 mm) makes labels too large. */
    private const CHART_WIDTH_MM = 125;

    /** @param array<string, mixed> $report DoctorService::report() */
    public function render(array $report): string
    {
        $colors = self::tokens();
        $html = View::render('doctor/report', [
            'r' => $report,
            'css' => self::css($colors),
            'chartImage' => fn (array $chart, array $strip, int $decimals): string => self::image(self::chartSvg($chart, $strip, $decimals, $colors), (int) $chart['width'], (int) $chart['height'] + ($strip === [] ? 0 : 30)),
        ], null);

        $cache = Paths::storage('cache/dompdf');
        if (!is_dir($cache)) {
            @mkdir($cache, 0775, true);
        }
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('tempDir', $cache);
        $options->set('fontCache', $cache);
        $options->set('chroot', [Paths::root()]);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Light-theme custom properties from tokens.css (rule: colors only from tokens).
     *
     * @return array<string, string> name (without --) => value
     */
    public static function tokens(): array
    {
        $css = (string) file_get_contents(Paths::root('public/assets/css/tokens.css'));
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);
        if (!preg_match('/:root\s*\{(.*?)\}/s', $css, $m)) {
            return [];
        }
        preg_match_all('/--([a-z0-9-]+)\s*:\s*([^;]+);/i', $m[1], $vars, PREG_SET_ORDER);
        $out = [];
        foreach ($vars as $v) {
            $out[$v[1]] = trim($v[2]);
        }

        return $out;
    }

    /** report.css with var(--x) replaced by token values (dompdf has no custom properties). */
    public static function css(array $colors): string
    {
        $css = (string) file_get_contents(Paths::root('app/Views/doctor/report.css'));

        return (string) preg_replace_callback('/var\(--([a-z0-9-]+)\)/i', static fn (array $m): string => $colors[$m[1]] ?? 'inherit', $css);
    }

    /**
     * Standalone SVG (attributes instead of CSS classes) for a LabChart::build() result.
     *
     * @param array<string, mixed> $chart
     * @param list<array<string, mixed>> $strip
     * @param array<string, string> $c
     */
    public static function chartSvg(array $chart, array $strip, int $decimals, array $c): string
    {
        $w = (int) $chart['width'];
        $stripH = $strip === [] ? 0 : 30;
        $h = (int) $chart['height'] + $stripH;
        $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $col = static fn (string $name): string => $esc($c[$name] ?? '#000000');
        $font = 'font-family="DejaVu Sans, sans-serif"';
        $o = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        if ($chart['band'] !== null) {
            $b = $chart['band'];
            $o .= '<rect x="' . $b['x'] . '" y="' . $b['y'] . '" width="' . $b['width'] . '" height="' . $b['height'] . '" fill="' . $col('bg') . '"/>';
        }
        foreach ($chart['grid'] as $g) {
            $o .= '<line x1="' . $chart['left'] . '" x2="' . $chart['right'] . '" y1="' . $g['y'] . '" y2="' . $g['y'] . '" stroke="' . $col('line') . '" stroke-width="1"/>';
            $o .= '<text x="' . ($chart['left'] - 4) . '" y="' . ($g['y'] + 3) . '" text-anchor="end" font-size="9" ' . $font . ' fill="' . $col('muted') . '">' . $esc(num((float) $g['value'], $decimals)) . '</text>';
        }
        foreach ($chart['ticks'] as $i => $tick) {
            $label = t('date.month_short.' . $tick['month']) . ($i === 0 || $tick['month'] === 1 ? ' ' . substr((string) $tick['year'], 2) : '');
            $o .= '<text x="' . $tick['x'] . '" y="' . ($chart['bottom'] + 18) . '" text-anchor="middle" font-size="9" ' . $font . ' fill="' . $col('muted') . '">' . $esc($label) . '</text>';
        }
        if (count($chart['points']) > 1) {
            $o .= '<path d="' . $esc((string) $chart['path']) . '" fill="none" stroke="' . $col('primary') . '" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';
        }
        foreach ($chart['points'] as $pt) {
            $o .= '<circle cx="' . $pt['x'] . '" cy="' . $pt['y'] . '" r="' . ($pt['last'] ? 5 : 4) . '" fill="' . ($pt['out'] ? $col('accent') : $col('primary')) . '"/>';
        }
        if ($strip !== []) {
            $planLabel = require Paths::root('app/Views/partials/plan_label.php');
            $x = 0.0;
            $y = (int) $chart['height'] + 4;
            foreach ($strip as $s) {
                $sw = $w * $s['percent'] / 100;
                $fill = $s['current'] ? $col('accent') : ($s['summary'] === null ? $col('bg') : $col('line'));
                $o .= '<rect x="' . round($x, 1) . '" y="' . $y . '" width="' . max(0.5, round($sw - 1, 1)) . '" height="22" rx="5" fill="' . $fill . '"/>';
                if ($sw >= 60) {
                    $text = $s['summary'] === null ? t('lab.strip.no_plan') : $planLabel($s['summary']);
                    $o .= '<text x="' . round($x + 6, 1) . '" y="' . ($y + 15) . '" font-size="9" font-weight="bold" ' . $font . ' fill="' . ($s['current'] ? $col('on-accent') : $col('primary-ink')) . '">'
                        . $esc(mb_strimwidth($text, 0, (int) floor($sw / 6), '…')) . '</text>';
                }
                $x += $sw;
            }
        }

        return $o . '</svg>';
    }

    /** Chart as an <img> with explicit size in mm (dompdf ignores percentage sizes for SVG). */
    private static function image(string $svg, int $width, int $height): string
    {
        $w = self::CHART_WIDTH_MM;
        $h = round($w * $height / max(1, $width), 1);

        return '<img class="chart" src="data:image/svg+xml;base64,' . base64_encode($svg) . '" style="width:' . $w . 'mm;height:' . $h . 'mm" alt="">';
    }
}
