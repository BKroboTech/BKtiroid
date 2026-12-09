<?php
/** @var array{transport: string, from_email: string, smtp_host: string, smtp_port: string, smtp_username: string, smtp_encryption: string} $mail */
/** @var string $to */
/** @var int $step */
?>
<form method="post" action="/install/5" class="form" autocomplete="off">
  <?= csrf_field() ?>
  <fieldset>
    <legend><?= e(t('install.mail.transport')) ?></legend>
    <label class="radio"><input type="radio" name="transport" value="mail"<?= $mail['transport'] === 'mail' ? ' checked' : '' ?>><span><?= e(t('install.mail.transport_mail')) ?></span></label>
    <label class="radio"><input type="radio" name="transport" value="smtp"<?= $mail['transport'] === 'smtp' ? ' checked' : '' ?>><span><?= e(t('install.mail.transport_smtp')) ?></span></label>
  </fieldset>
  <label class="field">
    <span class="field__label"><?= e(t('install.mail.from')) ?></span>
    <input class="input" type="email" name="from_email" value="<?= e($mail['from_email']) ?>">
  </label>

  <p class="h3"><?= e(t('install.mail.smtp_heading')) ?></p>
  <div class="form__row form__row--2">
    <label class="field">
      <span class="field__label"><?= e(t('install.mail.smtp_host')) ?></span>
      <input class="input" name="smtp_host" value="<?= e($mail['smtp_host']) ?>">
    </label>
    <label class="field">
      <span class="field__label"><?= e(t('install.db.port')) ?></span>
      <input class="input" name="smtp_port" value="<?= e($mail['smtp_port']) ?>" inputmode="numeric">
    </label>
  </div>
  <label class="field">
    <span class="field__label"><?= e(t('install.db.username')) ?></span>
    <input class="input" name="smtp_username" value="<?= e($mail['smtp_username']) ?>">
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('install.db.password')) ?></span>
    <input class="input" type="password" name="smtp_password" autocomplete="new-password">
    <input type="hidden" name="keep_smtp_password" value="1">
    <span class="field__help"><?= e(t('install.keep_password')) ?></span>
  </label>
  <label class="field">
    <span class="field__label"><?= e(t('install.mail.encryption')) ?></span>
    <select class="select" name="smtp_encryption">
      <?php foreach (['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => t('install.mail.encryption_none')] as $value => $label): ?>
        <option value="<?= e($value) ?>"<?= $value === $mail['smtp_encryption'] ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>

  <p class="hint"><?= e(t('install.mail.test_hint', ['email' => $to])) ?></p>
  <div class="actions actions--between">
    <a class="btn btn--ghost" href="/install/4"><?= icon('chevron-left') ?><span><?= e(t('install.back')) ?></span></a>
    <div class="actions">
      <button class="btn btn--ghost" type="submit" name="action" value="skip"><?= e(t('install.mail.skip')) ?></button>
      <button class="btn btn--accent" type="submit" name="action" value="test"><span><?= e(t('install.mail.test')) ?></span><?= icon('chevron-right') ?></button>
    </div>
  </div>
</form>
