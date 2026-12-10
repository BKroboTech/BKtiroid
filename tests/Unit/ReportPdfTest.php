<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\LabChart;
use App\Services\ReportPdf;
use PHPUnit\Framework\TestCase;

final class ReportPdfTest extends TestCase
{
    public function testColorsComeFromTokens(): void
    {
        $tokens = ReportPdf::tokens();
        self::assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $tokens['primary']);
        self::assertArrayHasKey('on-accent', $tokens);
        $css = ReportPdf::css($tokens);
        self::assertStringNotContainsString('var(', $css, 'dompdf gets plain values.');
        self::assertStringContainsString($tokens['primary'], $css);
    }

    public function testStandaloneChartSvg(): void
    {
        $chart = LabChart::build([
            ['date' => '2026-09-01', 'value' => 1.2],
            ['date' => '2026-12-02', 'value' => 4.8, 'out' => true],
        ], [0.27, 4.2]);
        $svg = ReportPdf::chartSvg($chart, [], 2, ReportPdf::tokens());
        self::assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg"', $svg);
        self::assertStringNotContainsString('class=', $svg, 'No CSS classes inside an image.');
        self::assertSame(2, substr_count($svg, '<circle'));
        self::assertNotFalse(simplexml_load_string($svg), 'Well-formed XML.');
    }
}
