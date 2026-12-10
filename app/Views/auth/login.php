<?php
/** @var string|null $error */
/** @var string|null $notice */
/** @var string $email */
?>
<section class="card auth__card">
  <h2 class="h2"><?= e(t('auth.login.heading')) ?></h2>
  <p class="muted"><?= e(t('auth.login.intro')) ?></p>

  <?php if ($notice): ?>
    <p class="alert alert--info" role="status"><?= e($notice) ?></p>
  <?php endif; ?>
  <?php if ($error): ?>
    <p class="alert alert--error" role="alert"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post" action="/login" class="form" novalidate>
    <?= csrf_field() ?>
    <label class="field">
      <span class="field__label"><?= e(t('auth.field.email')) ?></span>
      <input class="input" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">
      <span class="field__label"><?= e(t('auth.field.password')) ?></span>
      <input class="input" type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.login.submit')) ?></button>
  </form>
  <p class="hint"><?= e(t('auth.login.remember_hint')) ?></p>
</section>
