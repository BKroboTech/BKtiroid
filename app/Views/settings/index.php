<?php
/** @var string $version */
/** @var array<string, mixed>|null $user */
/** @var string|null $flash */
use App\Controllers\SettingsController;

$currentTheme = in_array($user['theme'] ?? 'auto', SettingsController::THEMES, true) ? (string) $user['theme'] : 'auto';
?>
<h1 class="h1"><?= e(t('nav.settings')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash)) ?></p><?php endif; ?>

<nav class="card list-card" aria-label="<?= e(t('nav.settings')) ?>">
  <a class="list-row" href="/medication">
    <?= icon('pill') ?>
    <span class="list-row__text">
      <span class="list-row__title"><?= e(t('medication.title')) ?></span>
      <span class="list-row__detail"><?= e(t('settings.medication.detail')) ?></span>
    </span>
    <?= icon('chevron-right') ?>
  </a>
  <a class="list-row" href="/settings/notifications">
    <?= icon('bell') ?>
    <span class="list-row__text">
      <span class="list-row__title"><?= e(t('notify.title')) ?></span>
      <span class="list-row__detail"><?= e(t('settings.notify.detail')) ?></span>
    </span>
    <?= icon('chevron-right') ?>
  </a>
  <a class="list-row" href="/appointments">
    <?= icon('calendar') ?>
    <span class="list-row__text">
      <span class="list-row__title"><?= e(t('appointment.title')) ?></span>
      <span class="list-row__detail"><?= e(t('settings.appointment.detail')) ?></span>
    </span>
    <?= icon('chevron-right') ?>
  </a>
  <a class="list-row" href="/supply">
    <?= icon('box') ?>
    <span class="list-row__text">
      <span class="list-row__title"><?= e(t('supply.title')) ?></span>
      <span class="list-row__detail"><?= e(t('settings.supply.detail')) ?></span>
    </span>
    <?= icon('chevron-right') ?>
  </a>
  <a class="list-row" href="/settings/backup">
    <?= icon('archive') ?>
    <span class="list-row__text">
      <span class="list-row__title"><?= e(t('backup.title')) ?></span>
      <span class="list-row__detail"><?= e(t('settings.backup.detail')) ?></span>
    </span>
    <?= icon('chevron-right') ?>
  </a>
</nav>

<section class="card" aria-labelledby="theme-title">
  <h2 class="h3" id="theme-title"><?= icon('moon') ?> <?= e(t('settings.theme.title')) ?></h2>
  <form class="form" method="post" action="/settings/theme">
    <?= csrf_field() ?>
    <fieldset class="segmented segmented--3 segmented--radio">
      <legend class="visually-hidden"><?= e(t('settings.theme.title')) ?></legend>
      <?php foreach (SettingsController::THEMES as $theme): ?>
        <label class="segmented__item">
          <input type="radio" name="theme" value="<?= e($theme) ?>"<?= $theme === $currentTheme ? ' checked' : '' ?>>
          <span><?= e(t('settings.theme.' . $theme)) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <button class="btn btn--primary" type="submit"><?= icon('check') ?><span><?= e(t('common.save')) ?></span></button>
    <p class="hint"><?= e(t('settings.theme.hint')) ?></p>
  </form>
</section>

<section class="card">
  <h2 class="h3"><?= e(t('settings.security.title')) ?></h2>
  <div class="actions">
    <form method="post" action="/lock">
      <?= csrf_field() ?>
      <button class="btn btn--primary" type="submit"><?= icon('lock') ?><span><?= e(t('auth.lock')) ?></span></button>
    </form>
    <form method="post" action="/logout">
      <?= csrf_field() ?>
      <button class="btn btn--ghost" type="submit"><?= icon('logout') ?><span><?= e(t('auth.logout')) ?></span></button>
    </form>
  </div>
  <p class="hint"><?= e(t('auth.logout.hint')) ?></p>
</section>

<footer class="footer">
  <p class="small muted"><?= e(t('app.name')) ?> v<?= e($version) ?> · <?= e(t('app.byline')) ?></p>
  <p class="small muted"><?= e(t('app.disclaimer')) ?></p>
</footer>
