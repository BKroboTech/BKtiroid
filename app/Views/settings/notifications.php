<?php
/** @var array<string, mixed> $settings */
/** @var bool $configured */
/** @var string $vapid */
/** @var list<array<string, mixed>> $devices */
/** @var array<string, mixed>|null $shortcut */
/** @var string|null $shortcutUrl */
/** @var string|null $flash */
/** @var string|null $error */
use App\Services\NotificationService;
use App\Support\Csrf;
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('notify.title')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error)) ?></p><?php endif; ?>

<section class="card" aria-labelledby="push-title">
  <h2 class="h3" id="push-title"><?= e(t('notify.push.title')) ?></h2>
  <?php if (!$configured): ?>
    <p class="muted"><?= e(t('notify.push.not_configured')) ?></p>
  <?php else: ?>
    <div class="push" data-push data-key="<?= e($vapid) ?>" data-csrf="<?= e(Csrf::token()) ?>"
         data-text-on="<?= e(t('notify.push.state_on')) ?>" data-text-off="<?= e(t('notify.push.state_off')) ?>"
         data-text-denied="<?= e(t('notify.push.state_denied')) ?>" data-text-unsupported="<?= e(t('notify.push.state_unsupported')) ?>"
         data-text-error="<?= e(t('notify.push.state_error')) ?>">
      <p class="push__state" data-push-state role="status"><?= e(t('notify.push.state_checking')) ?></p>
      <button class="btn btn--accent btn--block" type="button" data-push-on hidden><?= icon('bell') ?><span><?= e(t('notify.push.enable')) ?></span></button>
      <button class="btn btn--ghost btn--block" type="button" data-push-off hidden><?= icon('x') ?><span><?= e(t('notify.push.disable')) ?></span></button>
    </div>
    <p class="hint"><?= e(t('notify.push.ios_hint')) ?></p>
    <p class="hint"><?= e(t('notify.push.delay_hint')) ?></p>
    <?php if ($devices !== []): ?>
      <h3 class="h4"><?= e(t('notify.push.devices')) ?></h3>
      <ul class="value-list">
        <?php foreach ($devices as $d): ?>
          <li class="value-row">
            <span class="value-row__text">
              <span class="value-row__name"><?= e((string) $d['device']) ?></span>
              <span class="value-row__meta"><?= e(t('notify.push.device_added', ['date' => format_date((string) $d['added'], 'short')])) ?><?php if ($d['last_success'] !== null): ?> · <?= e(t('notify.push.device_last', ['date' => format_date((string) $d['last_success'], 'short')])) ?><?php endif; ?></span>
            </span>
            <form method="post" action="/push/<?= e((string) $d['id']) ?>/delete">
              <?= csrf_field() ?>
              <button class="icon-btn icon-btn--small" type="submit" aria-label="<?= e(t('notify.push.device_remove', ['name' => (string) $d['device']])) ?>"><?= icon('x') ?></button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
      <form method="post" action="/settings/notifications/test">
        <?= csrf_field() ?>
        <button class="btn btn--ghost" type="submit"><?= icon('bell') ?><span><?= e(t('notify.push.test')) ?></span></button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="card" aria-labelledby="times-title">
  <h2 class="h3" id="times-title"><?= e(t('notify.times.title')) ?></h2>
  <form class="form" method="post" action="/settings/notifications">
    <?= csrf_field() ?>
    <div class="form__row form__row--half">
      <label class="field" for="reminder_time">
        <span class="field__label"><?= e(t('notify.times.reminder')) ?></span>
        <input class="input" type="time" id="reminder_time" name="reminder_time" value="<?= e((string) $settings['reminder_time']) ?>" required>
      </label>
      <label class="field" for="final_alert_time">
        <span class="field__label"><?= e(t('notify.times.final')) ?></span>
        <input class="input" type="time" id="final_alert_time" name="final_alert_time" value="<?= e((string) $settings['final_alert_time']) ?>" required aria-describedby="final-hint">
      </label>
    </div>
    <p class="hint" id="final-hint"><?= e(t('notify.times.final_hint')) ?></p>
    <label class="field" for="snooze_minutes">
      <span class="field__label"><?= e(t('notify.times.snooze')) ?></span>
      <input class="input input--short" type="number" id="snooze_minutes" name="snooze_minutes" min="<?= NotificationService::SNOOZE_MIN ?>" max="<?= NotificationService::SNOOZE_MAX ?>" step="1" inputmode="numeric" value="<?= e((string) $settings['snooze_minutes']) ?>" required>
    </label>
    <label class="check">
      <input type="checkbox" name="breakfast_timer_enabled" value="1"<?= $settings['breakfast_timer_enabled'] ? ' checked' : '' ?>>
      <span><?= e(t('notify.times.breakfast_on')) ?></span>
    </label>
    <label class="field" for="breakfast_wait_minutes">
      <span class="field__label"><?= e(t('notify.times.breakfast')) ?></span>
      <input class="input input--short" type="number" id="breakfast_wait_minutes" name="breakfast_wait_minutes" min="<?= NotificationService::BREAKFAST_MIN ?>" max="<?= NotificationService::BREAKFAST_MAX ?>" step="1" inputmode="numeric" value="<?= e((string) $settings['breakfast_wait_minutes']) ?>" required aria-describedby="breakfast-hint">
    </label>
    <p class="hint" id="breakfast-hint"><?= e(t('notify.times.breakfast_hint')) ?></p>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('check') ?><span><?= e(t('notify.times.save')) ?></span></button>
  </form>
</section>

<section class="card" id="shortcut" aria-labelledby="shortcut-title">
  <h2 class="h3" id="shortcut-title"><?= e(t('notify.shortcut.title')) ?></h2>
  <p class="muted small"><?= e(t('notify.shortcut.text', ['time' => (string) $settings['final_alert_time']])) ?></p>
  <?php if ($shortcutUrl !== null): ?>
    <label class="field" for="shortcut-url">
      <span class="field__label"><?= e(t('notify.shortcut.url')) ?></span>
      <input class="input input--mono" id="shortcut-url" value="<?= e($shortcutUrl) ?>" readonly>
    </label>
    <button class="btn btn--accent" type="button" data-copy="#shortcut-url" data-copied="<?= e(t('notify.shortcut.copied')) ?>"><?= icon('file') ?><span><?= e(t('notify.shortcut.copy')) ?></span></button>
    <p class="alert alert--warn"><?= e(t('notify.shortcut.once')) ?></p>
  <?php elseif ($shortcut !== null): ?>
    <p class="small"><?= e(t('notify.shortcut.active', ['date' => format_date(substr((string) $shortcut['created_at'], 0, 10), 'short')])) ?><?php if ($shortcut['last_used_at'] !== null): ?> · <?= e(t('notify.shortcut.last_used', ['date' => format_date(substr((string) $shortcut['last_used_at'], 0, 10), 'short')])) ?><?php endif; ?></p>
  <?php endif; ?>
  <div class="actions">
    <form method="post" action="/settings/notifications/shortcut">
      <?= csrf_field() ?>
      <button class="btn <?= $shortcut === null ? 'btn--accent' : 'btn--ghost' ?>" type="submit"><?= icon($shortcut === null ? 'plus' : 'undo') ?><span><?= e(t($shortcut === null ? 'notify.shortcut.create' : 'notify.shortcut.regenerate')) ?></span></button>
    </form>
    <?php if ($shortcut !== null): ?>
      <form method="post" action="/settings/notifications/shortcut/revoke">
        <?= csrf_field() ?>
        <button class="btn btn--danger" type="submit"><?= icon('x') ?><span><?= e(t('notify.shortcut.revoke')) ?></span></button>
      </form>
    <?php endif; ?>
  </div>
  <?php if ($shortcut !== null): ?><p class="hint"><?= e(t('notify.shortcut.regenerate_hint')) ?></p><?php endif; ?>
  <details class="details-inline">
    <summary><?= e(t('notify.shortcut.howto')) ?></summary>
    <ol class="steps">
      <?php for ($i = 1; $i <= 6; $i++): ?>
        <li><?= e(t('notify.shortcut.step' . $i, ['time' => (string) $settings['final_alert_time']])) ?></li>
      <?php endfor; ?>
    </ol>
    <p class="hint"><?= e(t('notify.shortcut.response')) ?> <code>{"date":"2026-12-09","taken":false,"total_ug":0,"target_ug":75}</code></p>
  </details>
</section>
<script type="module" src="<?= e(asset('js/push.js')) ?>"></script>
<script type="module" src="<?= e(asset('js/copy.js')) ?>"></script>
