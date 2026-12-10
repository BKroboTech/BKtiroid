<?php
/** @var string $content */
/** @var array<string, mixed>|null $user */
/** @var string|null $nav */
// F34: the account's theme; every signed-in page gets it even if the controller passed no user.
$themeUser = isset($user['theme']) ? $user : \App\Support\Kernel::auth()->user();
$themeAttr = isset($themeUser['theme']) && in_array($themeUser['theme'], ['light', 'dark'], true) ? $themeUser['theme'] : null;
$hasNav = isset($nav) && $nav !== '';
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>"<?= $themeAttr ? ' data-theme="' . e($themeAttr) . '"' : '' ?>>
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page<?= $hasNav ? ' page--tabs' : '' ?>" data-offline-text="<?= e(t('common.offline')) ?>">
<main class="container">
<?= $content ?>
</main>
<?php if ($hasNav) { require __DIR__ . '/../partials/tabbar.php'; } ?>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
