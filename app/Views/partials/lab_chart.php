<?php
/**
 * Server-side SVG chart (F17, F19) and the dose strip under it.
 *
 * @var array<string, mixed> $chart  LabChart::build()
 * @var list<array<string, mixed>> $strip LabChart::doseStrip()
 * @var string $chartLabel accessible description
 * @var int $chartDecimals
 */
$planLabel = require __DIR__ . '/plan_label.php';
$tickLabel = static function (array $tick, int $index): string {
    $label = t('date.month_short.' . $tick['month']);

    return $index === 0 || $tick['month'] === 1 ? $label . ' ' . substr((string) $tick['year'], 2) : $label;
};
$w = (int) $chart['width'];
?>
<svg class="chart" viewBox="0 0 <?= $w ?> <?= (int) $chart['height'] ?>" role="img" aria-label="<?= e($chartLabel) ?>">
  <?php if ($chart['band'] !== null): ?>
    <rect class="chart__band" x="<?= e((string) $chart['band']['x']) ?>" y="<?= e((string) $chart['band']['y']) ?>" width="<?= e((string) $chart['band']['width']) ?>" height="<?= e((string) $chart['band']['height']) ?>" rx="4"></rect>
  <?php endif; ?>
  <?php foreach ($chart['grid'] as $g): ?>
    <line class="chart__grid" x1="<?= (int) $chart['left'] ?>" x2="<?= (int) $chart['right'] ?>" y1="<?= e((string) $g['y']) ?>" y2="<?= e((string) $g['y']) ?>"></line>
    <text class="chart__axis" x="<?= (int) $chart['left'] - 4 ?>" y="<?= e((string) ($g['y'] + 3)) ?>" text-anchor="end"><?= e(num((float) $g['value'], $chartDecimals)) ?></text>
  <?php endforeach; ?>
  <?php foreach ($chart['ticks'] as $i => $tick): ?>
    <text class="chart__axis" x="<?= e((string) $tick['x']) ?>" y="<?= (int) $chart['bottom'] + 18 ?>" text-anchor="middle"><?= e($tickLabel($tick, $i)) ?></text>
  <?php endforeach; ?>
  <?php if (count($chart['points']) > 1): ?>
    <path class="chart__line" d="<?= e($chart['path']) ?>"></path>
  <?php endif; ?>
  <?php foreach ($chart['points'] as $pt): ?>
    <circle class="chart__pt<?= $pt['out'] ? ' chart__pt--out' : '' ?><?= $pt['last'] ? ' chart__pt--last' : '' ?>" cx="<?= e((string) $pt['x']) ?>" cy="<?= e((string) $pt['y']) ?>" r="<?= $pt['last'] ? 6 : 4.5 ?>"><?php if ($pt['label'] !== ''): ?><title><?= e($pt['label']) ?></title><?php endif; ?></circle>
  <?php endforeach; ?>
</svg>
<?php if ($strip !== []): ?>
  <?php
    $x = 0.0;
    $segments = [];
    foreach ($strip as $seg0) {
        $width = $w * $seg0['percent'] / 100;
        $text = $seg0['summary'] === null ? t('lab.strip.no_plan') : $planLabel($seg0['summary']);
        $segments[] = ['x' => $x, 'width' => $width, 'text' => $text, 'current' => $seg0['current'], 'none' => $seg0['summary'] === null, 'from' => $seg0['from'], 'to' => $seg0['to']];
        $x += $width;
    }
  ?>
  <svg class="dose-strip" viewBox="0 0 <?= $w ?> 26" role="img" aria-label="<?= e(t('lab.strip.aria', ['list' => implode('; ', array_map(static fn ($x) => format_date($x['from'], 'short') . ' – ' . format_date($x['to'], 'short') . ': ' . $x['text'], $segments))])) ?>">
    <?php foreach ($segments as $seg): ?>
      <rect class="dose-strip__seg<?= $seg['current'] ? ' is-current' : '' ?><?= $seg['none'] ? ' is-none' : '' ?>" x="<?= e((string) round($seg['x'], 1)) ?>" y="0" width="<?= e((string) max(0.5, round($seg['width'] - 1, 1))) ?>" height="26" rx="6"><title><?= e($seg['text']) ?></title></rect>
      <?php if ($seg['width'] >= 60): ?>
        <text class="dose-strip__text<?= $seg['current'] ? ' is-current' : '' ?>" x="<?= e((string) round($seg['x'] + 8, 1)) ?>" y="17"><?= e(mb_strimwidth($seg['text'], 0, (int) floor($seg['width'] / 6.5), '…')) ?></text>
      <?php endif; ?>
    <?php endforeach; ?>
  </svg>
<?php endif; ?>
