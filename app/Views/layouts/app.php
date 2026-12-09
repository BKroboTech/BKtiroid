<?php
/** @var string $content */
/** @var array<string, mixed>|null $user */
$themeAttr = isset($user['theme']) && in_array($user['theme'], ['light', 'dark'], true) ? $user['theme'] : null;
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>"<?= $themeAttr ? ' data-theme="' . e($themeAttr) . '"' : '' ?>>
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page">
<main class="container">
<?= $content ?>
</main>
</body>
</html>
