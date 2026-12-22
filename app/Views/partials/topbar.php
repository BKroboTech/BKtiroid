<?php
/**
 * Shared top bar of the main tabs (SPEC §4 "Üst çubuk", v1.1.0): icon and title, language
 * picker (F35), theme buttons (F34) and a labelled Settings button.
 *
 * @var string $topTitle  plain text
 * @var string $topSub    already escaped HTML, may be ''
 */

use App\Controllers\SettingsController;
use App\Support\Kernel;

$topUser = Kernel::auth()->user();
$prefsTheme = in_array($topUser['theme'] ?? 'auto', SettingsController::THEMES, true) ? (string) $topUser['theme'] : 'auto';
$prefsBase = '/settings';
$prefsBack = (string) ($_SERVER['REQUEST_URI'] ?? '/');
?>
<header class="topbar topbar--tabs">
  <div class="topbar__row">
    <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
    <h1 class="topbar__greeting"><?= e($topTitle) ?></h1>
    <div class="topbar__tools">
      <?php require __DIR__ . '/prefs.php'; ?>
    </div>
  </div>
  <div class="topbar__row topbar__row--sub">
    <p class="topbar__sub"><?= $topSub ?></p>
    <a class="topbar__settings" href="/settings"><?= icon('gear') ?><span><?= e(t('nav.settings')) ?></span></a>
  </div>
</header>
