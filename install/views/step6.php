<?php
/** @var string|null $publicKey */
/** @var string|null $pushError */
/** @var int $step */
?>
<?php if ($publicKey !== null): ?>
  <p class="alert alert--ok"><?= icon('check') ?><span><?= e(t('install.push.ok')) ?></span></p>
  <p class="field__label"><?= e(t('install.push.public_key')) ?></p>
  <code class="codebox mono"><?= e($publicKey) ?></code>
<?php else: ?>
  <p class="alert alert--warn"><?= icon('alert') ?><span><?= e($pushError ?? t('install.push.error')) ?></span></p>
<?php endif; ?>
<p class="hint"><?= e(t('install.push.help')) ?></p>
<form method="post" action="/install/6" class="form">
  <?= csrf_field() ?>
  <?php require __DIR__ . '/_nav.php'; ?>
</form>
