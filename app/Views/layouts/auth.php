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
  <div class="auth__tools">
    <?php
    $prefsBase = '/guest';
    $prefsBack = \App\Support\App::request()->path();
    $prefsTheme = $theme ?? 'auto';
    require __DIR__ . '/../partials/prefs.php';
    ?>
  </div>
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
