<?php
/** @var array<string, mixed> $state */
/** @var string|null $flash */
/** @var string|null $error */
$date = $state['date'];
$med = $state['medication'];
$medName = (string) ($med['name'] ?? '');
$editable = $state['editable'];
$isToday = $date === $state['today'];
$timeDefault = $isToday ? $state['now']->format('H:i') : $state['reminder_time'];
$base = '/calendar/day/' . $date;
?>
<a class="back-link" href="<?= e('/calendar?view=month&date=' . $date) ?>"><?= icon('chevron-left') ?><span><?= e(t('nav.calendar')) ?></span></a>
<header class="page-head">
  <div>
    <h1 class="h2"><?= e(format_date($date, 'long')) ?></h1>
    <p class="muted small page-head__sub"><?= e((new DateTimeImmutable($date))->format('Y')) ?></p>
  </div>
  <span class="badge day--<?= e($state['status']) ?>"><?= e(t('calendar.status.' . $state['status'])) ?></span>
</header>

<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="card">
  <dl class="day-sum">
    <div><dt><?= e(t('calendar.day.total')) ?></dt><dd><?= e(mcg($state['total_ug'])) ?></dd></div>
    <div><dt><?= e(t('calendar.day.target')) ?></dt><dd><?= e($state['target_ug'] === null ? '–' : mcg($state['target_ug'])) ?></dd></div>
    <div><dt><?= e(t('calendar.day.first')) ?></dt><dd><?= e($state['first_taken'] ?? '–') ?></dd></div>
  </dl>
</section>

<section class="card checklist-card" aria-labelledby="entries-title">
  <div class="checklist-card__head">
    <h2 class="h3" id="entries-title"><?= e(t('calendar.day.tablets')) ?></h2>
    <?php if ($state['planned_count'] > 0): ?>
      <p class="checklist-card__count"><?= e(t('today.checklist.count', ['taken' => $state['taken_planned'], 'total' => $state['planned_count']])) ?></p>
    <?php endif; ?>
  </div>
  <?php $rows = array_merge($state['rows'], $state['extra']); ?>
  <?php if ($rows === []): ?>
    <p class="muted small"><?= e(t('calendar.day.empty')) ?></p>
  <?php endif; ?>
  <ul class="tablets">
    <?php foreach ($rows as $row): ?>
      <li class="tablet<?= $row['taken'] ? ' is-taken' : '' ?><?= $row['planned'] ? '' : ' is-extra' ?>">
        <span class="tablet__box" aria-hidden="true"><?= $row['taken'] ? icon('check') : '' ?></span>
        <span class="tablet__text">
          <span class="tablet__name"><?= e(trim($medName . ' ' . mcg($row['ug']))) ?></span>
          <span class="tablet__hint"><?= e($row['planned'] ? t('today.tablet.one') : t('today.tablet.extra')) ?></span>
        </span>
        <?php if ($row['taken']): ?>
          <span class="status status--ok"><?= e(t('today.tablet.taken_at', ['time' => (string) $row['time']])) ?></span>
          <?php if ($editable): ?>
            <form method="post" action="/dose/<?= e((string) $row['log_id']) ?>/delete">
              <?= csrf_field() ?>
              <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('today.tablet.delete', ['dose' => mcg($row['ug'])])) ?>"><?= icon('x') ?></button>
            </form>
          <?php endif; ?>
        <?php else: ?>
          <span class="status status--wait"><?= e(t('calendar.day.not_taken')) ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($editable && $state['entries'] !== []): ?>
    <a class="btn btn--ghost" href="<?= e($base . '/time') ?>"><?= icon('clock') ?><span><?= e(t('today.edit_time')) ?></span></a>
  <?php endif; ?>
</section>

<?php if (!$editable): ?>
  <p class="alert alert--info"><?= e(t('calendar.day.read_only', ['days' => $state['edit_window']])) ?></p>
<?php elseif ($med !== null): ?>
  <?php if ($state['planned_count'] > $state['taken_planned']): ?>
    <section class="card">
      <h2 class="h3"><?= e(t('calendar.day.mark_plan')) ?></h2>
      <form class="inline-form" method="post" action="<?= e($base . '/take-all') ?>">
        <?= csrf_field() ?>
        <label class="visually-hidden" for="time_all"><?= e(t('calendar.day.time')) ?></label>
        <input class="input input--time" type="time" id="time_all" name="time" value="<?= e($timeDefault) ?>" required>
        <button class="btn btn--accent" type="submit"><?= icon('check') ?><span><?= e(t('calendar.day.mark_plan_action')) ?></span></button>
      </form>
    </section>
  <?php endif; ?>
  <?php if ($state['strengths'] !== []): ?>
    <section class="card">
      <h2 class="h3"><?= e(t('calendar.day.add')) ?></h2>
      <form class="form" method="post" action="<?= e($base . '/take') ?>">
        <?= csrf_field() ?>
        <div class="form__row form__row--2">
          <label class="field" for="strength_id">
            <span class="field__label"><?= e(t('calendar.day.strength')) ?></span>
            <select class="select" id="strength_id" name="strength_id">
              <?php foreach ($state['strengths'] as $s): ?>
                <option value="<?= e((string) $s['id']) ?>"><?= e(mcg((int) $s['strength_ug'])) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field" for="time_one">
            <span class="field__label"><?= e(t('calendar.day.time')) ?></span>
            <input class="input" type="time" id="time_one" name="time" value="<?= e($timeDefault) ?>" required>
          </label>
        </div>
        <button class="btn btn--ghost" type="submit"><?= icon('plus') ?><span><?= e(t('calendar.day.add_action')) ?></span></button>
      </form>
    </section>
  <?php endif; ?>
<?php endif; ?>
