<?php
/** @var int $status */
?>
<section class="card card--center">
  <p class="eyebrow"><?= e((string) $status) ?></p>
  <h1 class="h1"><?= e(t($status === 410 ? 'share.gone.title' : 'share.missing.title')) ?></h1>
  <p class="muted"><?= e(t($status === 410 ? 'share.gone.message' : 'share.missing.message')) ?></p>
  <p class="small muted"><?= e(t('app.name')) ?> · <?= e(t('app.byline')) ?></p>
</section>
