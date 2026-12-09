<?php
/** @var array<string, mixed> $cal */
$view = $cal['view'];
$sum = $cal['summary'];
$today = $cal['today'];
$anchorDt = new DateTimeImmutable($cal['anchor']);
$label = match ($view) {
    'week' => t('calendar.week_label', ['from' => format_date($cal['from'], 'short'), 'to' => format_date($cal['to'], 'short')]),
    'year' => $anchorDt->format('Y'),
    default => t('date.format.month', ['month' => t('date.month.' . $anchorDt->format('n')), 'year' => $anchorDt->format('Y')]),
};
$url = static fn (string $v, string $d): string => '/calendar?view=' . rawurlencode($v) . '&date=' . rawurlencode($d);
$cellClass = static function (array $day, string $date) use ($today): string {
    return 'day day--' . $day['status'] . ($date === $today ? ' is-today' : '');
};
$statusLabel = static fn (string $status): string => t('calendar.status.' . $status);
$circ = 289.03; // 2πr for r = 46
$pct = (int) ($sum['regularity'] ?? 0);
?>
<header class="page-head">
  <div>
    <h1 class="h1"><?= e(t('nav.calendar')) ?></h1>
    <p class="muted small page-head__sub"><?= e($label) ?></p>
  </div>
  <nav class="segmented" aria-label="<?= e(t('calendar.view_label')) ?>">
    <?php foreach (['week', 'month', 'year'] as $v): ?>
      <a class="segmented__item<?= $view === $v ? ' is-active' : '' ?>" href="<?= e($url($v, $cal['anchor'])) ?>"<?= $view === $v ? ' aria-current="page"' : '' ?>><?= e(t('calendar.view.' . $v)) ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<section class="card cal" aria-labelledby="cal-title">
  <div class="cal__nav">
    <a class="icon-btn icon-btn--soft" href="<?= e($url($view, $cal['prev'])) ?>" aria-label="<?= e(t('calendar.prev.' . $view)) ?>"><?= icon('chevron-left') ?></a>
    <h2 class="cal__title" id="cal-title"><?= e($label) ?></h2>
    <a class="icon-btn icon-btn--soft" href="<?= e($url($view, $cal['next'])) ?>" aria-label="<?= e(t('calendar.next.' . $view)) ?>"><?= icon('chevron-right') ?></a>
  </div>

  <?php if ($view === 'week'): ?>
    <ul class="week-list">
      <?php foreach ($cal['days'] as $date => $day): ?>
        <?php $dt = new DateTimeImmutable($date); ?>
        <li>
          <?php
            $past = $date <= $today;
            $detail = $statusLabel($day['status']);
            if ($day['total'] > 0) {
                $detail .= ' · ' . mcg($day['total']) . ($day['target'] !== null ? ' / ' . mcg($day['target']) : '');
            } elseif ($past && $day['target'] !== null) {
                $detail .= ' · ' . t('calendar.day.target') . ' ' . mcg($day['target']);
            }
            $tag = $past ? 'a' : 'div';
          ?>
          <<?= $tag ?> class="week-row<?= $date === $today ? ' is-today' : '' ?>"<?= $past ? ' href="' . e('/calendar/day/' . $date) . '"' : '' ?>>
            <span class="<?= e($cellClass($day, $date)) ?>" aria-hidden="true"><?= e($dt->format('j')) ?></span>
            <span class="week-row__text">
              <span class="week-row__name"><?= e(t('date.weekday.' . $dt->format('N'))) ?></span>
              <span class="week-row__status"><?= e($detail) ?></span>
            </span>
            <?php if ($past): ?><?= icon('chevron-right') ?><?php endif; ?>
          </<?= $tag ?>>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="<?= $view === 'year' ? 'year-grid' : '' ?>">
      <?php foreach ($cal['weeks'] as $ym => $rows): ?>
        <?php $mdt = new DateTimeImmutable($ym . '-01'); ?>
        <div class="month<?= $view === 'year' ? ' month--mini' : '' ?>">
          <?php if ($view === 'year'): ?>
            <a class="month__title" href="<?= e($url('month', $ym . '-01')) ?>"><?= e(t('date.month.' . $mdt->format('n'))) ?></a>
          <?php endif; ?>
          <div class="month__grid" role="grid" aria-label="<?= e(t('date.format.month', ['month' => t('date.month.' . $mdt->format('n')), 'year' => $mdt->format('Y')])) ?>">
            <div class="month__row month__row--head" role="row">
              <?php for ($i = 1; $i <= 7; $i++): ?><span role="columnheader" class="month__wd"><?= e(t('date.weekday_short.' . $i)) ?></span><?php endfor; ?>
            </div>
            <?php foreach ($rows as $row): ?>
              <div class="month__row" role="row">
                <?php foreach ($row as $date): ?>
                  <?php if ($date === null): ?>
                    <span class="day day--pad" role="gridcell"></span>
                  <?php else: ?>
                    <?php $day = $cal['days'][$date]; $num = (new DateTimeImmutable($date))->format('j'); ?>
                    <?php if ($date <= $today): ?>
                      <a role="gridcell" class="<?= e($cellClass($day, $date)) ?>" href="<?= e('/calendar/day/' . $date) ?>" aria-label="<?= e(format_date($date) . ' · ' . $statusLabel($day['status'])) ?>"><?= $view === 'year' ? '' : e($num) ?></a>
                    <?php else: ?>
                      <span role="gridcell" class="<?= e($cellClass($day, $date)) ?>" aria-label="<?= e(format_date($date)) ?>"><?= $view === 'year' ? '' : e($num) ?></span>
                    <?php endif; ?>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <ul class="legend" aria-label="<?= e(t('calendar.legend')) ?>">
    <li><span class="legend__dot day--full"></span><?= e(t('calendar.status.full')) ?></li>
    <li><span class="legend__dot day--different"></span><?= e(t('calendar.status.different')) ?></li>
    <li><span class="legend__dot day--skipped"></span><?= e(t('calendar.status.skipped')) ?></li>
  </ul>
</section>

<section class="card summary" aria-labelledby="summary-title">
  <h2 class="visually-hidden" id="summary-title"><?= e(t('calendar.summary.title')) ?></h2>
  <div class="summary__ring">
    <svg viewBox="0 0 112 112" role="img" aria-label="<?= e($sum['regularity'] === null ? t('calendar.summary.no_data') : t('calendar.summary.regularity_aria', ['percent' => $pct])) ?>">
      <circle class="big-ring__track" cx="56" cy="56" r="46"/>
      <?php if ($pct > 0): ?>
        <circle class="big-ring__bar" cx="56" cy="56" r="46" stroke-dasharray="<?= e((string) round($circ * $pct / 100, 2)) ?> <?= e((string) $circ) ?>" transform="rotate(-90 56 56)"/>
      <?php endif; ?>
    </svg>
    <span class="summary__pct"><?= e($sum['regularity'] === null ? '–' : t('calendar.summary.percent', ['percent' => $pct])) ?><small><?= e(t('calendar.summary.regularity')) ?></small></span>
  </div>
  <dl class="summary__list">
    <div><dt><?= e(t('calendar.summary.taken')) ?></dt><dd><?= e($sum['taken'] . ' / ' . $sum['tracked']) ?></dd></div>
    <div><dt><?= e(t('calendar.summary.skipped')) ?></dt><dd class="is-miss"><?= e((string) $sum['skipped']) ?></dd></div>
    <div><dt><?= e(t('calendar.summary.longest_gap')) ?></dt><dd><?= e(t('calendar.days', ['count' => $sum['longest_gap']])) ?></dd></div>
    <div><dt><?= e(t('calendar.summary.average')) ?></dt><dd><?= e($sum['average_ug'] === null ? '–' : mcg($sum['average_ug'])) ?></dd></div>
  </dl>
</section>

<section class="stats" aria-label="<?= e(t('calendar.now_label')) ?>">
  <div class="stat stat--primary"><p class="stat__label"><?= e(t('calendar.streak')) ?></p><p class="stat__value"><?= e(t('calendar.days', ['count' => $cal['streak']])) ?></p></div>
  <div class="stat"><p class="stat__label"><?= e(t('calendar.current_gap')) ?></p><p class="stat__value<?= $cal['current_gap'] > 0 ? ' is-miss' : '' ?>"><?= e(t('calendar.days', ['count' => $cal['current_gap']])) ?></p></div>
</section>

<section class="card" aria-labelledby="heat-title">
  <div class="card__head">
    <h2 class="h3" id="heat-title"><?= e(t('calendar.heatmap.title', ['weeks' => \App\Services\CalendarService::HEATMAP_WEEKS])) ?></h2>
    <p class="muted small"><?= e(t('date.weekday_short.1') . ' → ' . t('date.weekday_short.7')) ?></p>
  </div>
  <div class="heatmap">
    <?php foreach ($cal['heatmap'] as $date => $day): ?>
      <?php if ($date <= $today): ?>
        <a class="<?= e('heat ' . $cellClass($day, $date)) ?>" href="<?= e('/calendar/day/' . $date) ?>" aria-label="<?= e(format_date($date) . ' · ' . $statusLabel($day['status'])) ?>"></a>
      <?php else: ?>
        <span class="<?= e('heat ' . $cellClass($day, $date)) ?>" aria-hidden="true"></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</section>
