<?php
/** @var string $content */
/** @var array<string, mixed>|null $user */
/** @var string|null $nav */
$themeAttr = isset($user['theme']) && in_array($user['theme'], ['light', 'dark'], true) ? $user['theme'] : null;
$hasNav = isset($nav) && $nav !== '';
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>"<?= $themeAttr ? ' data-theme="' . e($themeAttr) . '"' : '' ?>>
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page<?= $hasNav ? ' page--tabs' : '' ?>">
<main class="container">
<?= $content ?>
</main>
<?php if ($hasNav) { require __DIR__ . '/../partials/tabbar.php'; } ?>
</body>
</html>
