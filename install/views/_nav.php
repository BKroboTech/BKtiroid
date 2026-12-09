<?php
/** @var int $step */
/** @var string|null $submitLabel */
/** @var bool|null $disabled */
?>
<div class="actions actions--between">
  <?php if ($step > 1): ?>
    <a class="btn btn--ghost" href="/install/<?= e((string) ($step - 1)) ?>"><?= icon('chevron-left') ?><span><?= e(t('install.back')) ?></span></a>
  <?php else: ?>
    <span></span>
  <?php endif; ?>
  <button class="btn btn--accent" type="submit"<?= !empty($disabled) ? ' disabled' : '' ?>>
    <span><?= e($submitLabel ?? t('install.next')) ?></span><?= icon('chevron-right') ?>
  </button>
</div>
