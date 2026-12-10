<?php
/**
 * Doctor view body (F27), shared by the signed-in Doctor screen and the read-only
 * share view (F29). Large, readable, for showing in a consultation.
 *
 * @var array<string, mixed> $d DoctorService::page()
 * @var bool $shared read-only share view: no links into the app
 * @var callable(int): string $fileUrl document URL
 * @var callable(int): string $periodUrl URL for another period
 */
use App\Services\DoctorService;

$composition = require __DIR__ . '/composition.php';
$eventText = require __DIR__ . '/event_text.php';
$med = $d['medication'];
$s = $d['stats'];
$changes = array_values(array_filter($d['events'], static fn ($ev) => $ev['old'] !== null));
?>
<section class="med-card doctor-card">
  <?php if ($med === null): ?>
    <p class="med-card__dose med-card__dose--empty"><?= e(t('doctor.no_medication')) ?></p>
  <?php else: ?>
    <p class="med-card__sub"><?= e((string) $med['name']) ?><?= ($med['ingredient'] ?? '') !== '' ? ' · ' . e(t('ingredient.' . $med['ingredient'])) : '' ?></p>
    <?php if ($d['target'] !== null): ?>
      <p class="med-card__dose"><?= e((string) $d['target']) ?> <span><?= e(t('doctor.mcg_day')) ?></span></p>
      <p class="med-card__sub"><?= e($composition($d['tablets'])) ?></p>
      <p class="med-card__chip"><?= e(t('medication.dose_since', ['date' => format_date((string) $d['since']), 'days' => (int) $d['since_days']])) ?></p>
    <?php else: ?>
      <p class="med-card__dose med-card__dose--empty"><?= e(t('medication.no_plan')) ?></p>
    <?php endif; ?>
    <p class="med-card__sub"><?= e(t('medication.since', ['date' => format_date((string) $med['started_on']), 'days' => (int) $d['started_days']])) ?></p>
  <?php endif; ?>
</section>

<section class="card" aria-labelledby="adh-title">
  <div class="card-head">
    <h2 class="h3" id="adh-title"><?= e(t('doctor.adherence', ['days' => $d['period']['days']])) ?></h2>
  </div>
  <nav class="chips chips--scroll chips--tight" aria-label="<?= e(t('doctor.period_label')) ?>">
    <?php foreach (DoctorService::PERIODS as $p): ?>
      <a class="chip<?= $p === $d['period']['days'] ? ' is-on' : '' ?>" href="<?= e($periodUrl($p)) ?>"<?= $p === $d['period']['days'] ? ' aria-current="true"' : '' ?>><?= e(t('doctor.days', ['days' => $p])) ?></a>
    <?php endforeach; ?>
  </nav>
  <p class="muted small"><?= e(format_date($d['period']['from'])) ?> – <?= e(format_date($d['period']['to'])) ?></p>
  <div class="stat-grid">
    <div class="stat"><span class="stat__value"><?= $s['regularity'] === null ? '–' : e(t('calendar.summary.percent', ['percent' => $s['regularity']])) ?></span><span class="stat__label"><?= e(t('calendar.summary.regularity')) ?></span></div>
    <div class="stat"><span class="stat__value"><?= (int) $s['taken'] ?></span><span class="stat__label"><?= e(t('calendar.summary.taken')) ?></span></div>
    <div class="stat"><span class="stat__value"><?= (int) $s['skipped'] ?></span><span class="stat__label"><?= e(t('calendar.summary.skipped')) ?></span></div>
    <div class="stat"><span class="stat__value"><?= (int) $s['longest_gap'] ?></span><span class="stat__label"><?= e(t('calendar.summary.longest_gap')) ?></span></div>
  </div>
  <?php if ($s['average_ug'] !== null): ?><p class="muted small"><?= e(t('calendar.summary.average')) ?>: <?= e(mcg((int) $s['average_ug'])) ?></p><?php endif; ?>
</section>

<section class="card" aria-labelledby="changes-title">
  <h2 class="h3" id="changes-title"><?= e(t('timeline.title')) ?></h2>
  <?php if ($changes === []): ?><p class="muted"><?= e(t('timeline.none')) ?></p><?php endif; ?>
  <?php if ($d['events'] !== []): ?>
    <ul class="value-list">
      <?php foreach ($d['events'] as $ev): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e($eventText($ev)) ?></span>
            <span class="value-row__meta"><?= e(format_date((string) $ev['event_date'])) ?><?= ($ev['note'] ?? '') !== '' ? ' · ' . e((string) $ev['note']) : '' ?></span>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<section class="card" aria-labelledby="labs-title">
  <h2 class="h3" id="labs-title"><?= e(t('doctor.labs')) ?></h2>
  <?php if ($d['labs'] === []): ?><p class="muted"><?= e(t('doctor.no_labs')) ?></p><?php endif; ?>
  <?php foreach ($d['labs'] as $series): ?>
    <?php $last = $series['last']; ?>
    <div class="doctor-lab">
      <div class="doctor-lab__head">
        <h3 class="doctor-lab__name"><?= e(lab_name($series['test'])) ?> <span><?= e((string) $series['unit']) ?></span></h3>
        <p class="doctor-lab__value<?= $last['out'] ? ' is-out' : '' ?>"><?= e($last['display']) ?> <small><?= e((string) $last['unit']) ?></small></p>
      </div>
      <p class="muted small"><?= e(t('doctor.last_value', ['date' => format_date((string) $last['date']), 'count' => count($series['rows'])])) ?><?php if ($last['ref_display'] !== null): ?> · <?= e(t('lab.ref', ['range' => $last['ref_display']])) ?><?php endif; ?><?php if ($last['out']): ?> · <?= e(t('lab.out_of_range')) ?><?php endif; ?></p>
      <?php if ($series['chart'] !== null && count($series['chart']['points']) > 1): ?>
        <?php
          $chart = $series['chart'];
          $strip = $series['strip'];
          $chartDecimals = (int) $series['decimals'];
          $chartLabel = t('lab.chart_aria', ['name' => lab_name($series['test']), 'count' => count($chart['points'])]);
          require __DIR__ . '/lab_chart.php';
        ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<?php if ($d['weight'] !== null): ?>
  <section class="card" aria-labelledby="weight-title">
    <div class="doctor-lab__head">
      <h2 class="h3" id="weight-title"><?= e(t('doctor.weight')) ?></h2>
      <p class="doctor-lab__value"><?= e(num((float) $d['weight']['last']['kg'], 1)) ?> <small><?= e(t('weight.unit')) ?></small></p>
    </div>
    <p class="muted small"><?= e(t('doctor.last_value', ['date' => format_date((string) $d['weight']['last']['date']), 'count' => count($d['weight']['rows'])])) ?></p>
    <?php if ($d['weight']['chart'] !== null && count($d['weight']['chart']['points']) > 1): ?>
      <?php
        $chart = $d['weight']['chart'];
        $strip = $d['weight']['strip'];
        $chartDecimals = 1;
        $chartLabel = t('lab.chart_aria', ['name' => t('weight.title'), 'count' => count($chart['points'])]);
        require __DIR__ . '/lab_chart.php';
      ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($d['documents'] !== []): ?>
  <section class="card" aria-labelledby="docs-title">
    <h2 class="h3" id="docs-title"><?= e(t('lab.documents')) ?></h2>
    <ul class="value-list">
      <?php foreach ($d['documents'] as $doc): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e((string) $doc['original_name']) ?></span>
            <span class="value-row__meta"><?= e(format_date((string) $doc['local']['date'])) ?> · <?= e($doc['mime'] === 'application/pdf' ? 'PDF' : t('lab.photo')) ?></span>
          </span>
          <a class="text-link" href="<?= e($fileUrl((int) $doc['id'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('file') ?><span><?= e(t('lab.open')) ?></span></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<section class="card" aria-labelledby="appts-title">
  <h2 class="h3" id="appts-title"><?= e(t('appointment.card_title')) ?></h2>
  <?php if ($d['appointments'] === []): ?>
    <p class="muted"><?= e(t('appointment.none')) ?></p>
  <?php else: ?>
    <ul class="value-list">
      <?php foreach ($d['appointments'] as $ap): ?>
        <li class="value-row">
          <?= icon($ap['kind'] === 'lab' ? 'chart' : 'stethoscope') ?>
          <span class="value-row__text">
            <span class="value-row__name"><?= e(t('appointment.kind.' . $ap['kind'])) ?> · <?= e(format_date((string) $ap['local_date'])) ?><?= $ap['local_time'] !== null ? ' · ' . e((string) $ap['local_time']) : '' ?></span>
            <?php if (($ap['note'] ?? '') !== ''): ?><span class="value-row__meta"><?= e((string) $ap['note']) ?></span><?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if (!$shared): ?><a class="text-link" href="/appointments"><?= icon('plus') ?><span><?= e(t('appointment.manage')) ?></span></a><?php endif; ?>
</section>
