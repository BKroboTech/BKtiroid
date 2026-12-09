<?php
/** @var array{name: ?string, email: string} $user */
/** @var int $minPassword */
/** @var int $step */
?>
<form method="post" action="/install/4" class="form">
  <?= csrf_field() ?>
  <label class="field">
    <span class="field__label"><?= e(t('install.user.name')) ?></span>
    <input class="input" name="name" value="<?= e($user['name'] ?? '') ?>" maxlength="120" autocomplete="name">
    <span class="field__help"><?= e(t('install.user.name_help')) ?></span>
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('auth.field.email')) ?></span>
    <input class="input" type="email" name="email" value="<?= e($user['email']) ?>" required autocomplete="email">
  </label>
  <div class="form__row">
    <label class="field">
      <span class="field__label"><?= e(t('auth.field.password')) ?></span>
      <input class="input" type="password" name="password" minlength="<?= e((string) $minPassword) ?>" required autocomplete="new-password">
      <span class="field__help"><?= e(t('install.user.password_help', ['min' => $minPassword])) ?></span>
    </label>
    <label class="field">
      <span class="field__label"><?= e(t('install.user.password_confirm')) ?></span>
      <input class="input" type="password" name="password_confirm" required autocomplete="new-password">
    </label>
  </div>
  <div class="form__row">
    <label class="field">
      <span class="field__label"><?= e(t('install.user.pin')) ?></span>
      <input class="input" type="password" name="pin" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required autocomplete="off">
      <span class="field__help"><?= e(t('install.user.pin_help')) ?></span>
    </label>
    <label class="field">
      <span class="field__label"><?= e(t('install.user.pin_confirm')) ?></span>
      <input class="input" type="password" name="pin_confirm" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" required autocomplete="off">
    </label>
  </div>
  <?php require __DIR__ . '/_nav.php'; ?>
</form>
