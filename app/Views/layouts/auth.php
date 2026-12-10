<?php
/** @var string $content */
/** @var string|null $theme */
$themeAttr = isset($theme) && in_array($theme, ['light', 'dark'], true) ? $theme : null;
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>"<?= $themeAttr ? ' data-theme="' . e($themeAttr) . '"' : '' ?>>
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page page--auth" data-offline-text="<?= e(t('common.offline')) ?>">
<main class="auth">
  <?php $langPath = \App\Support\App::request()->path(); $current = \App\Support\App::i18n()->locale(); ?>
  <nav class="lang-switch" aria-label="<?= e(t('common.language')) ?>">
    <?php foreach (\App\Support\I18n::LOCALES as $code): ?>
      <a href="<?= e($langPath) ?>?lang=<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === $current ? ' aria-current="true"' : '' ?>><?= e(strtoupper($code)) ?></a>
    <?php endforeach; ?>
  </nav>
  <header class="brand">
    <img class="brand__icon" src="/assets/icons/icon-192.png" width="88" height="88" alt="">
    <h1 class="brand__name"><span class="brand__bk">BK</span>tiroid</h1>
    <p class="brand__tagline"><?= e(t('app.tagline')) ?></p>
    <p class="brand__byline"><?= e(t('app.byline')) ?></p>
  </header>
<?= $content ?>
</main>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
