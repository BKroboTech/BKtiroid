<?php
/** Offline page (F36). Cached by the service worker; must never contain personal data. */
?>
<section class="card card--center offline">
  <img class="brand__icon" src="/assets/icons/icon-192.png" width="72" height="72" alt="">
  <h1 class="h1"><?= e(t('offline.title')) ?></h1>
  <p class="muted"><?= e(t('offline.message')) ?></p>
  <a class="btn btn--primary" href="/"><?= e(t('offline.retry')) ?></a>
  <p class="small muted"><?= e(t('app.name')) ?> · <?= e(t('app.byline')) ?></p>
</section>
