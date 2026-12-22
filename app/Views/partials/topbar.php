<?php
/**
 * Shared top bar of the main tabs (SPEC §4 "Üst çubuk", v1.1.0): icon and title, language
 * picker (F35), theme buttons (F34) and a labelled Settings button.
 *
 * @var string $topTitle  plain text
 * @var string $topSub    already escaped HTML, may be ''
 */

use App\Controllers\SettingsController;
use App\Support\App;
use App\Support\I18n;
use App\Support\Kernel;

$topUser = Kernel::auth()->user();
$topTheme = in_array($topUser['theme'] ?? 'auto', SettingsController::THEMES, true) ? (string) $topUser['theme'] : 'auto';
$topLocale = App::i18n()->locale();
$topBack = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$topIcons = ['auto' => 'monitor', 'light' => 'sun', 'dark' => 'moon'];
?>
<header class="topbar topbar--tabs">
  <div class="topbar__row">
    <img class="topbar__icon" src="/assets/icons/icon-192.png" width="44" height="44" alt="">
    <h1 class="topbar__greeting"><?= e($topTitle) ?></h1>
    <div class="topbar__tools">
      <form class="lang-pick" method="post" action="/settings/language">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($topBack) ?>">
        <select class="lang-pick__select" name="locale" aria-label="<?= e(t('common.language')) ?>" data-autosubmit>
          <?php foreach (I18n::LOCALES as $code): ?>
            <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === $topLocale ? ' selected' : '' ?>><?= e(strtoupper($code)) ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn--small" type="submit"><?= e(t('common.save')) ?></button></noscript>
      </form>
      <form class="theme-switch" method="post" action="/settings/theme" role="group" aria-label="<?= e(t('settings.theme.title')) ?>" data-theme-switch>
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($topBack) ?>">
        <?php foreach (SettingsController::THEMES as $theme): ?>
          <button class="theme-switch__btn" type="submit" name="theme" value="<?= e($theme) ?>" aria-pressed="<?= $theme === $topTheme ? 'true' : 'false' ?>" aria-label="<?= e(t('settings.theme.' . $theme)) ?>" title="<?= e(t('settings.theme.' . $theme)) ?>"><?= icon($topIcons[$theme]) ?></button>
        <?php endforeach; ?>
      </form>
    </div>
  </div>
  <div class="topbar__row topbar__row--sub">
    <p class="topbar__sub"><?= $topSub ?></p>
    <a class="topbar__settings" href="/settings"><?= icon('gear') ?><span><?= e(t('nav.settings')) ?></span></a>
  </div>
</header>
