<?php
/** @var string $cronLine */
/** @var string $cronUrl */
/** @var int $step */
?>
<p class="field__label"><?= e(t('install.cron.cli')) ?></p>
<code class="codebox mono"><?= e($cronLine) ?></code>
<p class="hint"><?= e(t('install.cron.cli_help')) ?></p>

<p class="field__label"><?= e(t('install.cron.url')) ?></p>
<code class="codebox mono"><?= e($cronUrl) ?></code>
<p class="hint"><?= e(t('install.cron.url_help')) ?></p>

<p class="alert alert--warn"><?= icon('alert') ?><span><?= e(t('install.cron.delay_note')) ?></span></p>

<form method="post" action="/install/7" class="form">
  <?= csrf_field() ?>
  <?php require __DIR__ . '/_nav.php'; ?>
</form>
