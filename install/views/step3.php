<?php
/** @var array{url: string, locale: string, timezone: string} $app */
/** @var list<string> $locales */
/** @var list<string> $timezones */
/** @var bool $isHttps */
/** @var int $step */
?>
<form method="post" action="/install/3" class="form">
  <?= csrf_field() ?>
  <label class="field">
    <span class="field__label"><?= e(t('install.app.url')) ?></span>
    <input class="input" type="url" name="url" value="<?= e($app['url']) ?>" required>
    <span class="field__help"><?= e(t('install.app.url_help')) ?></span>
  </label>
  <?php if (!$isHttps): ?>
    <p class="alert alert--warn"><?= icon('alert') ?><span><?= e(t('install.env.https.warn')) ?></span></p>
  <?php endif; ?>
  <label class="field">
    <span class="field__label"><?= e(t('install.app.locale')) ?></span>
    <select class="select" name="locale">
      <?php foreach ($locales as $code): ?>
        <option value="<?= e($code) ?>"<?= $code === $app['locale'] ? ' selected' : '' ?>><?= e(\App\Support\App::i18n()->catalog($code)['_meta.name'] ?? $code) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('install.app.timezone')) ?></span>
    <select class="select" name="timezone">
      <?php foreach ($timezones as $tz): ?>
        <option value="<?= e($tz) ?>"<?= $tz === $app['timezone'] ? ' selected' : '' ?>><?= e($tz) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <?php require __DIR__ . '/_nav.php'; ?>
</form>
