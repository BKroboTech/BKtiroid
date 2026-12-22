<?php
/**
 * Language picker (F35) and theme buttons (F34), shared by the top bar and the sign-in screens.
 *
 * @var string $prefsBase   "/settings" (account) or "/guest" (before signing in)
 * @var string $prefsBack   same-site path to return to
 * @var string $prefsTheme  auto | light | dark
 */

use App\Controllers\SettingsController;
use App\Support\App;
use App\Support\I18n;

$prefsLocale = App::i18n()->locale();
$prefsIcons = ['auto' => 'monitor', 'light' => 'sun', 'dark' => 'moon'];
?>
<form class="lang-pick" method="post" action="<?= e($prefsBase) ?>/language">
  <?= csrf_field() ?>
  <input type="hidden" name="back" value="<?= e($prefsBack) ?>">
  <select class="lang-pick__select" name="locale" aria-label="<?= e(t('common.language')) ?>" data-autosubmit>
    <?php foreach (I18n::LOCALES as $code): ?>
      <option value="<?= e($code) ?>" lang="<?= e($code) ?>"<?= $code === $prefsLocale ? ' selected' : '' ?>><?= e(strtoupper($code)) ?></option>
    <?php endforeach; ?>
  </select>
  <noscript><button class="btn btn--small" type="submit"><?= e(t('common.save')) ?></button></noscript>
</form>
<form class="theme-switch" method="post" action="<?= e($prefsBase) ?>/theme" role="group" aria-label="<?= e(t('settings.theme.title')) ?>" data-theme-switch>
  <?= csrf_field() ?>
  <input type="hidden" name="back" value="<?= e($prefsBack) ?>">
  <?php foreach (SettingsController::THEMES as $theme): ?>
    <button class="theme-switch__btn" type="submit" name="theme" value="<?= e($theme) ?>" aria-pressed="<?= $theme === $prefsTheme ? 'true' : 'false' ?>" aria-label="<?= e(t('settings.theme.' . $theme)) ?>" title="<?= e(t('settings.theme.' . $theme)) ?>"><?= icon($prefsIcons[$theme]) ?></button>
  <?php endforeach; ?>
</form>
