<?php
/** @var array<string, mixed> $user */
/** @var string $version */
$name = trim((string) ($user['name'] ?? ''));
?>
<header class="topbar">
  <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
  <div>
    <p class="topbar__greeting"><?= e($name !== '' ? t('home.greeting_name', ['name' => $name]) : t('home.greeting')) ?></p>
    <p class="muted small"><?= e(t('app.name')) ?> · <?= e(t('app.tagline')) ?></p>
  </div>
</header>

<section class="card">
  <h1 class="h2"><?= e(t('home.placeholder.title')) ?></h1>
  <p class="muted"><?= e(t('home.placeholder.text')) ?></p>
</section>

<section class="card">
  <div class="actions">
    <form method="post" action="/lock">
      <?= csrf_field() ?>
      <button class="btn btn--primary" type="submit"><?= icon('lock') ?><span><?= e(t('auth.lock')) ?></span></button>
    </form>
    <form method="post" action="/logout">
      <?= csrf_field() ?>
      <button class="btn btn--ghost" type="submit"><?= icon('logout') ?><span><?= e(t('auth.logout')) ?></span></button>
    </form>
  </div>
  <p class="hint"><?= e(t('auth.logout.hint')) ?></p>
</section>

<footer class="footer">
  <p class="small muted"><?= e(t('app.name')) ?> v<?= e($version) ?> · <?= e(t('app.byline')) ?></p>
  <p class="small muted"><?= e(t('app.disclaimer')) ?></p>
</footer>
