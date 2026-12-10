<?php
/**
 * PDF report (F28). Rendered without a layout and fed to dompdf: no scripts, no
 * external resources. Charts are data: URIs from ReportPdf::chartSvg().
 *
 * @var array<string, mixed> $r DoctorService::report()
 * @var string $css
 * @var callable(array, array, int): string $chartImage returns a ready <img> tag
 */
use App\Services\DoseRules;

$composition = require __DIR__ . '/../partials/composition.php';
$eventText = require __DIR__ . '/../partials/event_text.php';
$med = $r['medication'];
$s = $r['stats'];
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>">
<head>
<meta charset="utf-8">
<title><?= e(t('report.title')) ?></title>
<style><?= $css ?></style>
</head>
<body>
<div class="footer"><?= e(t('report.footer', ['date' => format_date($r['generated']->format('Y-m-d')), 'time' => $r['generated']->format('H:i')])) ?> · <?= e(t('app.disclaimer')) ?></div>

<table class="head">
  <tr>
    <td>
      <h1><?= e(t('report.title')) ?></h1>
      <?php if ($r['name'] !== ''): ?><p><b><?= e($r['name']) ?></b></p><?php endif; ?>
      <p class="muted"><?= e(t('report.period', ['from' => format_date($r['from']), 'to' => format_date($r['to'])])) ?></p>
    </td>
    <td class="brand"><b>BKtiroid</b><br><?= e(t('app.tagline')) ?><br><?= e(t('app.byline')) ?></td>
  </tr>
</table>

<h2><?= e(t('report.medication')) ?></h2>
<?php if ($med === null): ?>
  <p class="muted"><?= e(t('doctor.no_medication')) ?></p>
<?php else: ?>
  <p><b><?= e((string) $med['name']) ?></b><?= ($med['ingredient'] ?? '') !== '' ? ' · ' . e(t('ingredient.' . $med['ingredient'])) : '' ?></p>
  <?php if ($r['target'] !== null): ?>
    <p><?= e(t('report.current_dose', ['dose' => mcg((int) $r['target']), 'tablets' => $composition($r['tablets'])])) ?></p>
    <p class="muted"><?= e(t('medication.dose_since', ['date' => format_date((string) $r['since']), 'days' => (int) $r['since_days']])) ?></p>
  <?php endif; ?>
  <p class="muted"><?= e(t('medication.since', ['date' => format_date((string) $med['started_on']), 'days' => (int) $r['started_days']])) ?></p>
<?php endif; ?>

<?php if ($r['events'] !== []): ?>
  <h3><?= e(t('timeline.title')) ?></h3>
  <table class="data">
    <tr><th><?= e(t('report.date')) ?></th><th><?= e(t('report.change')) ?></th><th><?= e(t('report.note')) ?></th></tr>
    <?php foreach ($r['events'] as $ev): ?>
      <tr><td><?= e(format_date((string) $ev['event_date'])) ?></td><td><?= e($eventText($ev)) ?></td><td><?= e((string) ($ev['note'] ?? '')) ?></td></tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<h2><?= e(t('report.adherence')) ?></h2>
<table class="stats">
  <tr>
    <td><span class="big"><?= $s['regularity'] === null ? '–' : e(t('calendar.summary.percent', ['percent' => $s['regularity']])) ?></span><?= e(t('calendar.summary.regularity')) ?></td>
    <td><span class="big"><?= (int) $s['taken'] ?></span><?= e(t('calendar.summary.taken')) ?></td>
    <td><span class="big"><?= (int) $s['skipped'] ?></span><?= e(t('calendar.summary.skipped')) ?></td>
    <td><span class="big"><?= (int) $s['longest_gap'] ?></span><?= e(t('calendar.summary.longest_gap')) ?></td>
  </tr>
</table>
<?php if ($s['average_ug'] !== null): ?><p class="muted small"><?= e(t('calendar.summary.average')) ?>: <?= e(mcg((int) $s['average_ug'])) ?> · <?= e(t('report.different_days', ['count' => (int) $s['different']])) ?></p><?php endif; ?>

<?php if ($r['labs'] !== []): ?>
  <?php foreach ($r['labs'] as $i => $series): ?>
    <div class="avoid">
      <?php if ($i === 0): ?><h2><?= e(t('report.labs')) ?></h2><?php endif; ?>
      <h3><?= e(lab_name($series['test'])) ?> · <?= e((string) $series['unit']) ?></h3>
      <?php if ($series['chart'] !== null): ?><?= $chartImage($series['chart'], $series['strip'], (int) $series['decimals']) ?><?php endif; ?>
      <table class="data">
        <tr><th><?= e(t('report.date')) ?></th><th class="num"><?= e(t('lab.value')) ?></th><th><?= e(t('lab.unit')) ?></th><th><?= e(t('report.reference')) ?></th></tr>
        <?php foreach ($series['rows'] as $row): ?>
          <tr>
            <td><?= e(format_date((string) $row['date'])) ?> <?= e((string) $row['time']) ?></td>
            <td class="num<?= $row['out'] ? ' out' : '' ?>"><?= e($row['display']) ?><?= $row['out'] ? ' *' : '' ?></td>
            <td><?= e((string) $row['unit']) ?></td>
            <td><?= e((string) ($row['ref_display'] ?? '–')) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endforeach; ?>
  <p class="muted small"><?= e(t('report.out_note')) ?></p>
<?php endif; ?>

<?php if ($r['weight'] !== null): ?>
  <div class="avoid">
    <h2><?= e(t('weight.title')) ?></h2>
    <?php if ($r['weight']['chart'] !== null): ?><?= $chartImage($r['weight']['chart'], $r['weight']['strip'], 1) ?><?php endif; ?>
    <table class="data">
      <tr><th><?= e(t('report.date')) ?></th><th class="num"><?= e(t('weight.kg')) ?></th><th><?= e(t('report.note')) ?></th></tr>
      <?php foreach ($r['weight']['rows'] as $w): ?>
        <tr><td><?= e(format_date((string) $w['date'])) ?></td><td class="num"><?= e(num((float) $w['kg'], 1)) ?></td><td><?= e((string) ($w['note'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endif; ?>

<h2><?= e(t('report.daily')) ?></h2>
<table class="data">
  <tr><th><?= e(t('report.date')) ?></th><th class="num"><?= e(t('calendar.day.target')) ?></th><th class="num"><?= e(t('calendar.day.total')) ?></th><th><?= e(t('report.status')) ?></th></tr>
  <?php foreach ($r['days'] as $date => $d): ?>
    <tr>
      <td><?= e(format_date((string) $date)) ?></td>
      <td class="num"><?= $d['target'] === null ? '–' : e(mcg((int) $d['target'])) ?></td>
      <td class="num"><?= (int) $d['total'] > 0 ? e(mcg((int) $d['total'])) : '–' ?></td>
      <td class="<?= $d['status'] === DoseRules::SKIPPED ? 'skipped' : ($d['status'] === DoseRules::DIFFERENT ? 'different' : '') ?>"><?= e(t('calendar.status.' . $d['status'])) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
</body>
</html>
