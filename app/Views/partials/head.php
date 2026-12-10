<?php
/** @var string|null $title */
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0B72B9" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0A1628" media="(prefers-color-scheme: dark)">
<title><?= e(isset($title) && $title !== '' ? $title . ' · ' . t('app.name') : t('app.name')) ?></title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/favicon.ico" sizes="48x48">
<link rel="icon" href="/assets/icons/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="BKtiroid">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
