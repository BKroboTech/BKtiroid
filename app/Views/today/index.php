<?php
/** @var array<string, mixed> $user */
/** @var array<string, mixed> $state */
/** @var string|null $flash */
/** @var array<string, mixed>|null $notify NotificationService::todayInfo() */
$composition = require __DIR__ . '/../partials/composition.php';
$hour = (int) $state['now']->format('G');
$greeting = $hour >= 5 && $hour < 12 ? 'morning' : ($hour >= 12 && $hour < 18 ? 'day' : 'evening');
$name = trim((string) ($user['name'] ?? ''));
$med = $state['medication'];
$tablets = $state['tablets'];
$card = $state['card'];
$circ = 163.36; // 2πr for r = 26
$dash = round($circ * $state['progress'] / 100, 2);
?>
<header class="topbar">
  <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
  <div class="topbar__text">
    <h1 class="topbar__greeting"><?= e($name !== '' ? t('today.greeting.' . $greeting . '_name', ['name' => $name]) : t('today.greeting.' . $greeting)) ?></h1>
    <p class="topbar__sub"><?= e(format_date($state['today'], 'long')) ?><?php if ($state['streak'] > 0): ?> · <span class="topbar__streak"><?= e(t('today.streak', ['count' => $state['streak']])) ?></span><?php endif; ?></p>
  </div>
  <a class="icon-btn" href="/settings" aria-label="<?= e(t('nav.settings')) ?>"><?= icon('gear') ?></a>
</header>

<?php if ($flash): ?>
  <p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p>
<?php endif; ?>

<?php if ($state['setup'] !== null): ?>
  <section class="card setup">
    <p class="eyebrow"><?= e(t('today.setup.eyebrow')) ?></p>
    <h2 class="h2"><?= e(t('today.setup.' . $state['setup'] . '.title')) ?></h2>
    <p class="muted"><?= e(t('today.setup.' . $state['setup'] . '.text')) ?></p>
    <a class="btn btn--accent btn--block" href="<?= $state['setup'] === 'medication' ? '/medication/choose' : '/medication#' . ($state['setup'] === 'plan' ? 'plan' : 'tablets') ?>">
      <span><?= e(t('today.setup.' . $state['setup'] . '.action')) ?></span><?= icon('chevron-right') ?>
    </a>
  </section>
<?php else: ?>

  <?php if ($card === 'not_taken' || $card === 'partial'): ?>
    <section class="dose-card dose-card--next" aria-labelledby="dose-card-title">
      <div class="dose-card__head">
        <p class="dose-card__eyebrow" id="dose-card-title"><?= e(t('today.next_dose')) ?></p>
        <p class="dose-card__chip"><?= e(t('today.tablet_progress', ['taken' => $state['taken_planned'], 'total' => $state['planned_count']])) ?></p>
      </div>
      <div class="dose-card__main">
        <p class="dose-card__time"><?= e($state['reminder_time']) ?></p>
        <svg class="ring" viewBox="0 0 64 64" role="img" aria-label="<?= e(t('today.progress', ['percent' => $state['progress']])) ?>">
          <circle class="ring__track" cx="32" cy="32" r="26"/>
          <?php if ($state['progress'] > 0): ?>
          <circle class="ring__bar" cx="32" cy="32" r="26" stroke-dasharray="<?= e((string) $dash) ?> <?= e((string) $circ) ?>" transform="rotate(-90 32 32)"/>
          <?php endif; ?>
          <text class="ring__text" x="32" y="37" text-anchor="middle"><?= e((string) $state['progress']) ?>%</text>
        </svg>
      </div>
      <div>
        <p class="dose-card__title"><?= e((string) $med['name']) ?> · <?= e(mcg((int) $state['target_ug'])) ?></p>
        <p class="dose-card__sub"><?= e($composition($tablets)) ?> · <?= e(t('today.empty_stomach')) ?></p>
        <?php if ($card === 'partial'): ?>
          <p class="dose-card__sub"><?= e(t('today.partial', ['total' => mcg($state['total_ug']), 'target' => mcg((int) $state['target_ug'])])) ?></p>
        <?php endif; ?>
      </div>
      <form method="post" action="/dose/take-all">
        <?= csrf_field() ?>
        <button class="btn btn--dark btn--block btn--lg" type="submit"><?= icon('check') ?><span><?= e(t('today.take_all')) ?></span></button>
      </form>
      <?php if ($card === 'not_taken' && $notify !== null): ?>
        <?php if ($notify['snooze'] !== null): ?>
          <p class="dose-card__snoozed" role="status"><?= icon('bell') ?><span><?= e(t('notify.snoozed_until', ['time' => $notify['snooze']])) ?></span></p>
        <?php else: ?>
          <form method="post" action="/dose/snooze">
            <?= csrf_field() ?>
            <button class="btn btn--ghost-dark btn--block" type="submit"><?= icon('bell') ?><span><?= e(t('notify.snooze', ['minutes' => $notify['snooze_minutes']])) ?></span></button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <section class="dose-card <?= $card === 'over' ? 'dose-card--over' : 'dose-card--done' ?>" aria-live="polite">
      <?php if ($card === 'over'): ?>
        <p class="dose-card__eyebrow"><?= icon('alert') ?> <?= e(t('today.over.title')) ?></p>
        <p class="dose-card__big"><?= e(mcg($state['total_ug'])) ?></p>
        <p class="dose-card__sub"><?= e(t('today.over.text', ['target' => mcg((int) $state['target_ug'])])) ?></p>
      <?php else: ?>
        <span class="dose-card__deco" aria-hidden="true"></span>
        <p class="dose-card__big"><?= e(t('today.done.question')) ?></p>
        <p class="dose-card__big dose-card__yes"><span class="dose-card__check" aria-hidden="true"><?= icon('check') ?></span><?= e(t('today.done.answer')) ?></p>
      <?php endif; ?>
      <p class="dose-card__meta"><?= e((string) $state['first_taken']) ?> · <?= e(mcg($state['total_ug'])) ?><?php if ($card === 'done' && $tablets !== []): ?> <span class="dose-card__muted">(<?= e($composition($tablets, false)) ?>)</span><?php endif; ?></p>
      <div class="actions">
        <a class="btn btn--light" href="/dose/time"><?= icon('clock') ?><span><?= e(t('today.edit_time')) ?></span></a>
        <form method="post" action="/dose/undo">
          <?= csrf_field() ?>
          <button class="btn btn--outline" type="submit"><?= icon('undo') ?><span><?= e(t('today.undo')) ?></span></button>
        </form>
      </div>
    </section>
  <?php endif; ?>

  <section class="card checklist-card" aria-labelledby="checklist-title">
    <div class="checklist-card__head">
      <h2 class="h3" id="checklist-title"><?= e(t('today.checklist.title', ['time' => $state['reminder_time']])) ?></h2>
      <p class="checklist-card__count"><?= e(t('today.checklist.count', ['taken' => $state['taken_planned'], 'total' => $state['planned_count']])) ?></p>
    </div>
    <ul class="tablets">
      <?php foreach (array_merge($state['rows'], $state['extra']) as $row): ?>
        <li class="tablet<?= $row['taken'] ? ' is-taken' : '' ?><?= $row['planned'] ? '' : ' is-extra' ?>">
          <?php if ($row['taken']): ?>
            <span class="tablet__box" aria-hidden="true"><?= icon('check') ?></span>
            <span class="tablet__text">
              <span class="tablet__name"><?= e((string) $med['name']) ?> <?= e(mcg($row['ug'])) ?></span>
              <span class="tablet__hint"><?= e($row['planned'] ? t('today.tablet.one') : t('today.tablet.extra')) ?></span>
            </span>
            <span class="status status--ok"><?= e(t('today.tablet.taken_at', ['time' => (string) $row['time']])) ?></span>
            <form method="post" action="/dose/<?= e((string) $row['log_id']) ?>/delete">
              <?= csrf_field() ?>
              <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('today.tablet.delete', ['dose' => mcg($row['ug'])])) ?>"><?= icon('x') ?></button>
            </form>
          <?php else: ?>
            <form class="tablet__form" method="post" action="/dose/take">
              <?= csrf_field() ?>
              <input type="hidden" name="strength_id" value="<?= e((string) $row['strength_id']) ?>">
              <button class="tablet__tap" type="submit">
                <span class="tablet__box" aria-hidden="true"></span>
                <span class="tablet__text">
                  <span class="tablet__name"><?= e((string) $med['name']) ?> <?= e(mcg($row['ug'])) ?></span>
                  <span class="tablet__hint"><?= e(t('today.tablet.tap')) ?></span>
                </span>
                <span class="status status--wait"><?= e(t('today.tablet.waiting')) ?></span>
              </button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php if (($notify['breakfast'] ?? null) !== null): ?>
    <?php $bf = $notify['breakfast']; ?>
    <section class="breakfast<?= $bf['done'] ? ' is-done' : '' ?>" data-breakfast data-end="<?= e((string) $bf['end_ms']) ?>" data-done-text="<?= e(t('notify.breakfast.ready')) ?>" data-left-text="<?= e(t('notify.breakfast.left', ['minutes' => '{m}'])) ?>" data-notify-title="<?= e(t('notify.breakfast.title')) ?>" data-notify-body="<?= e(t('notify.breakfast.body', ['minutes' => (string) ($notify['breakfast_minutes'] ?? '')])) ?>" aria-live="polite">
      <?= icon('coffee', 'icon breakfast__icon') ?>
      <span class="breakfast__text">
        <span class="breakfast__title" data-breakfast-title><?= e($bf['done'] ? t('notify.breakfast.ready') : t('notify.breakfast.left', ['minutes' => $bf['minutes_left']])) ?></span>
        <span class="breakfast__detail"><?= e(t('notify.breakfast.until', ['time' => $bf['end']])) ?></span>
      </span>
    </section>
    <script type="module" src="<?= e(asset('js/breakfast.js')) ?>"></script>
  <?php endif; ?>

  <?php if (($warnings ?? []) !== []): ?>
    <section class="warn-strip" aria-label="<?= e(t('supply.warn.title')) ?>">
      <?php foreach ($warnings as $w): ?>
        <a class="warn-strip__item" href="/supply">
          <?= icon($w['type'] === 'stock' ? 'box' : 'file') ?>
          <span class="warn-strip__text">
            <?php if ($w['type'] === 'stock'): ?>
              <span class="warn-strip__title"><?= e(t('supply.warn.stock_title', ['ug' => $w['ug']])) ?></span>
              <span class="warn-strip__detail"><?= e($w['days'] !== null
                  ? t('supply.warn.stock_text', ['count' => $w['count'], 'days' => $w['days']])
                  : t('supply.warn.stock_text_nodays', ['count' => $w['count']])) ?></span>
            <?php else: ?>
              <?php $left = (int) $w['days_left']; ?>
              <span class="warn-strip__title"><?= e(t('supply.warn.rx_title')) ?></span>
              <span class="warn-strip__detail"><?= e($left < 0 ? t('supply.warn.rx_expired', ['date' => format_date((string) $w['ends_on'])])
                  : ($left === 0 ? t('supply.warn.rx_today') : t('supply.warn.rx_text', ['days' => $left, 'date' => format_date((string) $w['ends_on'])]))) ?></span>
            <?php endif; ?>
          </span>
          <?= icon('chevron-right') ?>
        </a>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <section class="card" id="add" aria-labelledby="add-title">
    <h2 class="h3" id="add-title"><?= e(t('today.add.title')) ?></h2>
    <p class="muted small"><?= e(t('today.add.text')) ?></p>
    <div class="chips">
      <?php foreach ($state['strengths'] as $s): ?>
        <form method="post" action="/dose/take">
          <?= csrf_field() ?>
          <input type="hidden" name="strength_id" value="<?= e((string) $s['id']) ?>">
          <button class="chip" type="submit"><?= icon('plus') ?><span><?= e(mcg((int) $s['strength_ug'])) ?></span></button>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<p class="small muted footer-note"><?= e(t('app.disclaimer')) ?></p>
