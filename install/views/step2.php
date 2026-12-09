<?php
/** @var array{host: string, port: string, database: string, username: string} $db */
/** @var bool $hasPassword */
/** @var int $step */
?>
<form method="post" action="/install/2" class="form" autocomplete="off">
  <?= csrf_field() ?>
  <div class="form__row form__row--2">
    <label class="field">
      <span class="field__label"><?= e(t('install.db.host')) ?></span>
      <input class="input" name="host" value="<?= e($db['host']) ?>" required>
    </label>
    <label class="field">
      <span class="field__label"><?= e(t('install.db.port')) ?></span>
      <input class="input" name="port" value="<?= e($db['port']) ?>" inputmode="numeric" required>
    </label>
  </div>
  <label class="field">
    <span class="field__label"><?= e(t('install.db.database')) ?></span>
    <input class="input" name="database" value="<?= e($db['database']) ?>" required>
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('install.db.username')) ?></span>
    <input class="input" name="username" value="<?= e($db['username']) ?>" required>
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('install.db.password')) ?></span>
    <input class="input" type="password" name="password" autocomplete="new-password">
    <?php if ($hasPassword): ?>
      <input type="hidden" name="keep_password" value="1">
      <span class="field__help"><?= e(t('install.keep_password')) ?></span>
    <?php endif; ?>
  </label>
  <p class="hint"><?= e(t('install.db.help')) ?></p>
  <?php $submitLabel = t('install.db.submit'); require __DIR__ . '/_nav.php'; ?>
</form>
