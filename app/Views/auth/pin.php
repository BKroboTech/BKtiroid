<?php
/** @var string|null $error */
?>
<form method="post" action="/pin" class="pin" id="pin-form" autocomplete="off">
  <?= csrf_field() ?>
  <label class="visually-hidden" for="pin-input"><?= e(t('auth.pin.label')) ?></label>
  <input class="pin__input" id="pin-input" name="pin" type="password" inputmode="numeric"
         pattern="[0-9]{4}" maxlength="4" autocomplete="off" required autofocus>

  <p class="pin__prompt"><?= e(t('auth.pin.prompt')) ?></p>
  <div class="pin__dots" aria-hidden="true">
    <span class="pin__dot"></span><span class="pin__dot"></span><span class="pin__dot"></span><span class="pin__dot"></span>
  </div>

  <?php if ($error): ?>
    <p class="pin__error" role="alert"><?= e($error) ?></p>
  <?php endif; ?>

  <div class="keypad" hidden>
    <?php foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit): ?>
      <button class="keypad__key" type="button" data-digit="<?= e($digit) ?>"><?= e($digit) ?></button>
    <?php endforeach; ?>
    <span class="keypad__spacer"></span>
    <button class="keypad__key" type="button" data-digit="0">0</button>
    <button class="keypad__key keypad__key--icon" type="button" data-action="delete" aria-label="<?= e(t('auth.pin.delete')) ?>">
      <?= icon('backspace') ?>
    </button>
  </div>
  <noscript><button class="btn btn--accent btn--block" type="submit"><?= e(t('auth.pin.submit')) ?></button></noscript>
</form>
<p class="pin__forgot"><a href="/login"><?= e(t('auth.pin.forgot')) ?></a></p>
<script type="module" src="<?= e(asset('js/pin.js')) ?>"></script>
