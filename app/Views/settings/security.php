<?php
/** @var list<array<string, mixed>> $devices */
/** @var string|null $flash */
/** @var string|null $flashParams JSON */
/** @var string|null $error */
use App\Support\Passwords;

$params = $flashParams !== null ? (array) json_decode($flashParams, true) : [];
$stamp = static fn (\DateTimeImmutable $d): string => format_date($d->format('Y-m-d'), 'short') . ' ' . $d->format('H:i');
?>
<a class="back-link" href="/settings"><?= icon('chevron-left') ?><span><?= e(t('nav.settings')) ?></span></a>
<h1 class="h1"><?= e(t('security.title')) ?></h1>
<?php if ($flash): ?><p class="alert alert--ok" role="status"><?= e(t($flash, $params)) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert--error" role="alert"><?= e(t($error, $params)) ?></p><?php endif; ?>

<section class="card" aria-labelledby="devices-title">
  <h2 class="h3" id="devices-title"><?= e(t('security.devices.title')) ?></h2>
  <p class="muted"><?= e(t('security.devices.text')) ?></p>
  <ul class="value-list">
    <?php foreach ($devices as $d): ?>
      <li class="value-row">
        <span class="value-row__text">
          <span class="value-row__name"><?= e((string) $d['name']) ?><?php if ($d['current']): ?> <span class="badge badge--info"><?= e(t('security.devices.this')) ?></span><?php endif; ?></span>
          <span class="value-row__meta"><?= e(t('security.devices.added', ['when' => $stamp($d['added_local'])])) ?><?php if ($d['seen_local'] !== null): ?> · <?= e(t('security.devices.seen', ['when' => $stamp($d['seen_local'])])) ?><?php endif; ?></span>
        </span>
        <?php if (!$d['current']): ?>
          <form method="post" action="/settings/security/devices/<?= e((string) $d['id']) ?>/forget">
            <?= csrf_field() ?>
            <button class="btn btn--danger btn--small" type="submit"><?= e(t('security.devices.forget')) ?></button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="card" aria-labelledby="pw-title">
  <h2 class="h3" id="pw-title"><?= e(t('security.password.title')) ?></h2>
  <form class="form" method="post" action="/settings/security/password">
    <?= csrf_field() ?>
    <label class="field" for="pw_current">
      <span class="field__label"><?= e(t('security.current')) ?></span>
      <input class="input" type="password" id="pw_current" name="current" autocomplete="current-password" required>
    </label>
    <label class="field" for="pw_new">
      <span class="field__label"><?= e(t('security.password.new')) ?></span>
      <input class="input" type="password" id="pw_new" name="password" minlength="<?= Passwords::MIN_PASSWORD_LENGTH ?>" maxlength="200" autocomplete="new-password" required>
    </label>
    <label class="field" for="pw_new2">
      <span class="field__label"><?= e(t('security.password.confirm')) ?></span>
      <input class="input" type="password" id="pw_new2" name="password_confirm" minlength="<?= Passwords::MIN_PASSWORD_LENGTH ?>" maxlength="200" autocomplete="new-password" required>
    </label>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('lock') ?><span><?= e(t('security.password.save')) ?></span></button>
    <p class="hint"><?= e(t('security.password.hint', ['min' => Passwords::MIN_PASSWORD_LENGTH])) ?></p>
  </form>
</section>

<section class="card" aria-labelledby="pin-title">
  <h2 class="h3" id="pin-title"><?= e(t('security.pin.title')) ?></h2>
  <form class="form" method="post" action="/settings/security/pin">
    <?= csrf_field() ?>
    <label class="field" for="pin_current">
      <span class="field__label"><?= e(t('security.current')) ?></span>
      <input class="input" type="password" id="pin_current" name="current" autocomplete="current-password" required>
    </label>
    <div class="form__row form__row--half">
      <label class="field" for="pin_new">
        <span class="field__label"><?= e(t('security.pin.new')) ?></span>
        <input class="input" type="password" id="pin_new" name="pin" inputmode="numeric" pattern="\d{4}" minlength="4" maxlength="4" autocomplete="off" required>
      </label>
      <label class="field" for="pin_new2">
        <span class="field__label"><?= e(t('security.pin.confirm')) ?></span>
        <input class="input" type="password" id="pin_new2" name="pin_confirm" inputmode="numeric" pattern="\d{4}" minlength="4" maxlength="4" autocomplete="off" required>
      </label>
    </div>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('lock') ?><span><?= e(t('security.pin.save')) ?></span></button>
  </form>
</section>
