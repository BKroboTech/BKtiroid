<?php
/** @var string $content */
?>
<!doctype html>
<html lang="<?= e(\App\Support\App::i18n()->locale()) ?>">
<head>
<?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page">
<main class="container container--narrow">
<?= $content ?>
</main>
</body>
</html>
