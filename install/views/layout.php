<?php
/** @var string $content */
/** @var int $step */
/** @var int $steps */
/** @var string|null $error */
/** @var string|null $notice */
$locale = \App\Support\App::i18n()->locale();
?>
<!doctype html>
<html lang="<?= e($locale) ?>">
<head>
<?php require \App\Support\Paths::root('app/Views/partials/head.php'); ?>
</head>
<body class="page">
<main class="container container--wide">
  <header class="topbar">
    <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
    <div>
      <p class="topbar__greeting"><?= e(t('install.heading')) ?></p>
      <p class="muted small"><?= e(t('app.name')) ?> · <?= e(t('app.tagline')) ?> · <?= e(t('app.byline')) ?></p>
    </div>
  </header>

  <nav class="lang-switch" aria-label="<?= e(t('common.language')) ?>">
    <?php foreach (\App\Support\I18n::LOCALES as $code): ?>
      <a href="/install/<?= e((string) $step) ?>?lang=<?= e($code) ?>"<?= $code === $locale ? ' aria-current="true"' : '' ?>><?= e(strtoupper($code)) ?></a>
    <?php endforeach; ?>
  </nav>

  <ol class="steps" aria-label="<?= e(t('install.progress', ['step' => $step, 'steps' => $steps])) ?>">
    <?php for ($i = 1; $i <= $steps; $i++): ?>
      <li class="steps__item<?= $i < $step ? ' is-done' : ($i === $step ? ' is-current' : '') ?>"></li>
    <?php endfor; ?>
  </ol>

  <section class="card">
    <p class="eyebrow"><?= e(t('install.progress', ['step' => $step, 'steps' => $steps])) ?></p>
    <h1 class="h1"><?= e(t('install.step' . $step . '.title')) ?></h1>
    <p class="muted"><?= e(t('install.step' . $step . '.intro')) ?></p>

    <?php if ($notice): ?>
      <p class="alert alert--ok" role="status"><?= icon('check') ?><span><?= e($notice) ?></span></p>
    <?php endif; ?>
    <?php if ($error): ?>
      <p class="alert alert--error" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></p>
    <?php endif; ?>

    <?= $content ?>
  </section>

  <footer class="footer">
    <p class="small muted"><?= e(t('app.name')) ?> v<?= e(\App\Support\Version::current()) ?> · <?= e(t('app.disclaimer')) ?></p>
  </footer>
</main>
</body>
</html>
