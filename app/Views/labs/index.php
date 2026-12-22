<?php
/** @var array<string, mixed> $p LabService::page() */
/** @var array{date: string, time: string} $now */
/** @var string|null $flash */
/** @var string|null $error */
/** @var list<array<string, mixed>> $appointments */
$s = $p['series'];
$sel = $p['selected'];
$unit = $p['weight'] ? t('weight.unit') : (string) $s['unit'];
?>
<?php $topTitle = t('nav.labs'); $topSub = ''; require __DIR__ . '/../partials/topbar.php'; ?>
<div class="page-head page-head--end">
  <a class="btn btn--accent btn--small" href="/labs/add<?= $sel !== null ? '?test=' . e((string) $sel['id']) : '' ?>"><?= icon('plus') ?><span><?= e(t('lab.add.title')) ?></span></a>
</div>

<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<nav class="chips chips--scroll" aria-label="<?= e(t('lab.chips_label')) ?>">
  <?php foreach ($p['tests'] as $t): ?>
    <?php $on = $sel !== null && $sel['id'] === $t['id']; ?>
    <a class="chip<?= $on ? ' is-on' : '' ?>" href="/labs?test=<?= e((string) $t['id']) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e(lab_name($t, true)) ?></a>
  <?php endforeach; ?>
  <a class="chip<?= $p['weight'] ? ' is-on' : '' ?>" href="/labs?test=weight"<?= $p['weight'] ? ' aria-current="page"' : '' ?>><?= e(t('weight.title')) ?></a>
  <a class="chip chip--ghost" href="/labs/tests" aria-label="<?= e(t('lab.tests.title')) ?>"><?= icon('gear') ?></a>
</nav>

<section class="card chart-card" aria-labelledby="chart-title">
  <?php $last = $s['last']; ?>
  <div class="chart-card__head">
    <div>
      <h2 class="chart-card__title" id="chart-title">
        <?= e($p['weight'] ? t('weight.title') : lab_name($sel)) ?> · <?= e($unit) ?>
        <?php if ($last !== null): ?> · <?= e(t('lab.last', ['date' => format_date((string) $last['date'], 'short'), 'time' => (string) $last['time']])) ?><?php endif; ?>
      </h2>
      <?php if ($last !== null): ?>
        <p class="chart-card__value">
          <?php if ($p['weight']): ?>
            <?= e(num((float) $last['kg'], 1)) ?>
          <?php else: ?>
            <?= e($last['display']) ?><?php if ($last['unit'] !== $s['unit']): ?> <small><?= e($last['unit']) ?></small><?php endif; ?>
            <?php if ($last['out']): ?><span class="badge badge--warn"><?= e(t('lab.out_of_range')) ?></span><?php endif; ?>
          <?php endif; ?>
        </p>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($s['chart'] !== null): ?>
    <?php
      $chart = $s['chart'];
      $strip = $s['strip'];
      $chartDecimals = (int) $s['decimals'];
      $chartLabel = t('lab.chart_aria', ['name' => $p['weight'] ? t('weight.title') : lab_name($sel), 'count' => count($chart['points'])]);
      require __DIR__ . '/../partials/lab_chart.php';
    ?>
    <?php if (!$p['weight'] && $s['last'] !== null && $s['last']['ref_display'] !== null): ?>
      <p class="hint"><?= e(t('lab.band_hint', ['range' => $s['last']['ref_display'], 'unit' => $s['last']['unit']])) ?></p>
    <?php endif; ?>
  <?php else: ?>
    <p class="muted"><?= e($p['weight'] ? t('weight.empty') : t('lab.empty_test')) ?></p>
  <?php endif; ?>
</section>

<?php if ($p['weight']): ?>
  <section class="card" aria-labelledby="weight-add-title">
    <h2 class="h3" id="weight-add-title"><?= e(t('weight.add')) ?></h2>
    <form class="form" method="post" action="/labs/weight">
      <?= csrf_field() ?>
      <label class="field" for="kg">
        <span class="field__label"><?= e(t('weight.kg')) ?></span>
        <input class="input" id="kg" name="kg" inputmode="decimal" maxlength="6" placeholder="<?= e(t('weight.kg_placeholder')) ?>" required>
      </label>
      <div class="form__row form__row--half">
        <label class="field" for="w_date">
          <span class="field__label"><?= e(t('lab.date')) ?></span>
          <input class="input" type="date" id="w_date" name="date" max="<?= e($now['date']) ?>" value="<?= e($now['date']) ?>" required>
        </label>
        <label class="field" for="w_time">
          <span class="field__label"><?= e(t('lab.time')) ?></span>
          <input class="input" type="time" id="w_time" name="time" value="<?= e($now['time']) ?>" required>
        </label>
      </div>
      <label class="field" for="w_note">
        <span class="field__label"><?= e(t('lab.note')) ?></span>
        <input class="input" id="w_note" name="note" maxlength="255">
      </label>
      <button class="btn btn--accent btn--block" type="submit"><?= icon('check') ?><span><?= e(t('weight.save')) ?></span></button>
    </form>
  </section>
  <?php if ($s['rows'] !== []): ?>
    <section class="card" aria-labelledby="weight-list-title">
      <h2 class="h3" id="weight-list-title"><?= e(t('weight.list')) ?></h2>
      <ul class="value-list">
        <?php foreach ($s['rows'] as $w): ?>
          <li class="value-row">
            <div class="value-row__text">
              <p class="value-row__name"><?= e(format_date((string) $w['date'])) ?> · <?= e((string) $w['time']) ?></p>
              <?php if (($w['note'] ?? '') !== ''): ?><p class="value-row__meta"><?= e((string) $w['note']) ?></p><?php endif; ?>
            </div>
            <p class="value-row__value"><?= e(num((float) $w['kg'], 1)) ?> <span><?= e(t('weight.unit')) ?></span></p>
            <form method="post" action="/labs/weight/<?= e((string) $w['id']) ?>/delete">
              <?= csrf_field() ?>
              <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('weight.delete', ['kg' => num((float) $w['kg'], 1), 'date' => format_date((string) $w['date'])])) ?>"><?= icon('x') ?></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
<?php else: ?>
  <?php if ($s['rows'] !== []): ?>
    <section class="card" aria-labelledby="history-title">
      <h2 class="h3" id="history-title"><?= e(t('lab.history', ['name' => lab_name($sel)])) ?></h2>
      <ul class="value-list">
        <?php foreach ($s['rows'] as $r): ?>
          <li>
            <a class="value-row" href="/labs/session/<?= e((string) $r['session_id']) ?>">
              <span class="value-row__text">
                <span class="value-row__name"><?= e(format_date((string) $r['date'])) ?> · <?= e((string) $r['time']) ?></span>
                <?php if ($r['ref_display'] !== null): ?><span class="value-row__meta"><?= e(t('lab.ref', ['range' => $r['ref_display']])) ?></span><?php endif; ?>
              </span>
              <span class="value-row__value<?= $r['out'] ? ' is-out' : '' ?>"><?= e($r['display']) ?> <span><?= e($r['unit']) ?></span></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
<?php endif; ?>

<section class="card" aria-labelledby="appt-title">
  <div class="card-head">
    <h2 class="h3" id="appt-title"><?= e(t('appointment.card_title')) ?></h2>
    <a class="text-link" href="/appointments"><?= icon('plus') ?><span><?= e(t('appointment.manage')) ?></span></a>
  </div>
  <?php if (($appointments ?? []) === []): ?>
    <p class="muted small"><?= e(t('appointment.none')) ?></p>
  <?php else: ?>
    <ul class="value-list">
      <?php foreach ($appointments as $ap): ?>
        <li class="value-row">
          <?= icon($ap['kind'] === 'lab' ? 'chart' : 'stethoscope') ?>
          <span class="value-row__text">
            <span class="value-row__name"><?= e(t('appointment.kind.' . $ap['kind'])) ?></span>
            <span class="value-row__meta"><?= e(format_date((string) $ap['local_date'])) ?><?= $ap['local_time'] !== null ? ' · ' . e((string) $ap['local_time']) : '' ?></span>
          </span>
          <span class="value-row__value"><?= e((int) $ap['days'] === 0 ? t('appointment.today') : ((int) $ap['days'] === 1 ? t('appointment.tomorrow') : t('appointment.in_days', ['days' => (int) $ap['days']]))) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php if ($p['latest'] !== []): ?>
  <section class="card" aria-labelledby="latest-title">
    <h2 class="h3" id="latest-title"><?= e(t('lab.latest')) ?></h2>
    <ul class="value-list">
      <?php foreach ($p['latest'] as $r): ?>
        <li>
          <a class="value-row" href="/labs?test=<?= e((string) $r['test_id']) ?>">
            <span class="value-row__text">
              <span class="value-row__name"><?= e(lab_name($r['test'])) ?></span>
              <span class="value-row__meta"><?= e(format_date((string) $r['date'], 'short')) ?> · <?= e((string) $r['time']) ?></span>
            </span>
            <span class="value-row__value<?= $r['out'] ? ' is-out' : '' ?>"><?= e($r['display']) ?> <span><?= e($r['unit']) ?></span></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if ($p['documents'] !== []): ?>
  <section class="card" aria-labelledby="docs-title">
    <h2 class="h3" id="docs-title"><?= e(t('lab.documents')) ?></h2>
    <ul class="value-list">
      <?php foreach ($p['documents'] as $doc): ?>
        <li class="value-row">
          <span class="value-row__text">
            <span class="value-row__name"><?= e((string) $doc['original_name']) ?></span>
            <span class="value-row__meta"><?= e(format_date((string) $doc['local']['date'], 'short')) ?> · <?= e($doc['mime'] === 'application/pdf' ? 'PDF' : t('lab.photo')) ?> · <?= e(t('lab.values_count', ['count' => (int) $doc['result_count']])) ?></span>
          </span>
          <a class="text-link" href="/labs/file/<?= e((string) $doc['id']) ?>" target="_blank" rel="noopener"><?= icon('file') ?><span><?= e(t('lab.open')) ?></span></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if ($p['sessions'] !== []): ?>
  <section class="card" aria-labelledby="sessions-title">
    <h2 class="h3" id="sessions-title"><?= e(t('lab.sessions')) ?></h2>
    <ul class="value-list">
      <?php foreach ($p['sessions'] as $ses): ?>
        <li>
          <a class="value-row" href="/labs/session/<?= e((string) $ses['id']) ?>">
            <span class="value-row__text">
              <span class="value-row__name"><?= e(format_date((string) $ses['local']['date'])) ?> · <?= e((string) $ses['local']['time']) ?></span>
              <span class="value-row__meta"><?= e(implode(' · ', array_filter([(string) ($ses['laboratory'] ?? ''), t('lab.values_count', ['count' => (int) $ses['result_count']]), (int) $ses['attachment_count'] > 0 ? t('lab.files_count', ['count' => (int) $ses['attachment_count']]) : ''], static fn ($v) => $v !== ''))) ?></span>
            </span>
            <?= icon('chevron-right') ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
<p class="hint"><?= e(t('lab.no_advice')) ?></p>
